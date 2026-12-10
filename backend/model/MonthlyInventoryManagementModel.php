<?php
require_once __DIR__ . '/../config/db.php';

// Run a prepared SELECT query and return all rows as an array.
function monthlyInventoryRows($sql, $types = '', $values = array())
{
    global $conn;

    $statement = mysqli_prepare($conn, $sql);

    if ($types !== '') {
        // The ... operator passes each value as a separate parameter.
        mysqli_stmt_bind_param($statement, $types, ...$values);
    }

    mysqli_stmt_execute($statement);
    $result = mysqli_stmt_get_result($statement);

    $rows = array();
    if ($result) {
        $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
        mysqli_free_result($result);
    }

    mysqli_stmt_close($statement);

    return $rows;
}

// Get one inventory category. Archived categories are excluded by default.
function monthlyInventoryCategory($id, $archived = false)
{
    $sql = 'SELECT id, category, branch, is_archived
            FROM monthly_inventory_category_tbl
            WHERE id = ?';

    if (!$archived) {
        $sql .= ' AND is_archived = 0';
    }

    $sql .= ' LIMIT 1';

    $rows = monthlyInventoryRows($sql, 'i', array($id));

    if (!empty($rows)) {
        return $rows[0];
    }

    return false;
}

// Get inventory categories, optionally filtered by branch and archive status.
function monthlyInventoryCategories($branch = '', $archived = 0)
{
    $sql = 'SELECT id, category, branch, is_archived
            FROM monthly_inventory_category_tbl
            WHERE is_archived = ?';

    $types = 'i';
    $values = array($archived);

    if ($branch !== '') {
        $sql .= ' AND branch = ?';
        $types .= 's';
        $values[] = $branch;
    }

    $sql .= ' ORDER BY category, branch';

    return monthlyInventoryRows($sql, $types, $values);
}

// Keep the stored category intact; only Monthly Inventory labels omit the legacy checksheet suffix.
function monthlyInventoryDisplayCategory($category)
{
    return trim((string) preg_replace('/\s+Inspection\s+Check\s*sheet\s*$/i', '', (string) $category));
}

function monthlyInventoryWithDisplayLabel($category)
{
    if ($category) {
        $category['display_category'] = monthlyInventoryDisplayCategory($category['category'] ?? '');
    }
    return $category;
}

// Get archived categories and their latest archive details.
function monthlyInventoryArchivedCategories($branch = '')
{
    $sql = 'SELECT c.id, c.category, c.branch, h.archived_at, h.archived_by
            FROM monthly_inventory_category_tbl c
            LEFT JOIN monthly_inventory_category_archived_tbl h
                ON h.id = (
                    SELECT h2.id
                    FROM monthly_inventory_category_archived_tbl h2
                    WHERE h2.original_category_id = c.id
                    ORDER BY h2.archived_at DESC, h2.id DESC
                    LIMIT 1
                )
            WHERE c.is_archived = 1';

    $types = '';
    $values = array();

    if ($branch !== '') {
        $sql .= ' AND c.branch = ?';
        $types = 's';
        $values[] = $branch;
    }

    $sql .= ' ORDER BY h.archived_at DESC, c.category';

    return monthlyInventoryRows($sql, $types, $values);
}

// Check whether the same category name already exists in the same branch.
function monthlyInventoryCategoryExists($category, $branch, $exclude = 0)
{
    $sql = 'SELECT id
            FROM monthly_inventory_category_tbl
            WHERE LOWER(TRIM(category)) = LOWER(?)
              AND LOWER(TRIM(branch)) = LOWER(?)
              AND id <> ?
            LIMIT 1';

    $values = array(trim($category), trim($branch), $exclude);
    $rows = monthlyInventoryRows($sql, 'ssi', $values);

    return !empty($rows);
}

// Add a new category or update an existing active category.
function monthlyInventorySaveCategory($id, $category, $branch)
{
    global $conn;

    if ($id > 0) {
        $sql = 'UPDATE monthly_inventory_category_tbl
                SET category = ?, branch = ?
                WHERE id = ? AND is_archived = 0';

        $statement = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($statement, 'ssi', $category, $branch, $id);
        mysqli_stmt_execute($statement);
        mysqli_stmt_close($statement);

        return $id;
    }

    $sql = 'INSERT INTO monthly_inventory_category_tbl (category, branch, is_archived)
            VALUES (?, ?, 0)';

    $statement = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($statement, 'ss', $category, $branch);
    mysqli_stmt_execute($statement);

    $newId = (int) mysqli_insert_id($conn);
    mysqli_stmt_close($statement);

    return $newId;
}

// Archive a category and save its archive details in one transaction.
function monthlyInventoryArchiveCategory($id, $actor)
{
    global $conn;

    mysqli_begin_transaction($conn);

    try {
        $category = monthlyInventoryCategory($id);

        if (!$category) {
            throw new RuntimeException('Category unavailable.');
        }

        $sql = 'UPDATE monthly_inventory_category_tbl
                SET is_archived = 1
                WHERE id = ? AND is_archived = 0';

        $statement = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($statement, 'i', $id);
        mysqli_stmt_execute($statement);
        mysqli_stmt_close($statement);

        $sql = 'INSERT INTO monthly_inventory_category_archived_tbl
                    (original_category_id, category, branch, archived_by)
                VALUES (?, ?, ?, ?)';

        $statement = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param(
            $statement,
            'isss',
            $id,
            $category['category'],
            $category['branch'],
            $actor
        );
        mysqli_stmt_execute($statement);
        mysqli_stmt_close($statement);

        mysqli_commit($conn);
        return true;
    } catch (Throwable $error) {
        mysqli_rollback($conn);
        throw $error;
    }
}

// Restore an archived category if no active duplicate exists.
function monthlyInventoryRestoreCategory($id, $actor)
{
    global $conn;

    mysqli_begin_transaction($conn);

    try {
        $category = monthlyInventoryCategory($id, true);

        if (!$category || !(int) $category['is_archived']) {
            throw new RuntimeException('Archived category unavailable.');
        }

        $alreadyExists = monthlyInventoryCategoryExists(
            $category['category'],
            $category['branch'],
            $id
        );

        if ($alreadyExists) {
            throw new RuntimeException('An active category with this category and branch already exists.');
        }

        $sql = 'UPDATE monthly_inventory_category_tbl
                SET is_archived = 0
                WHERE id = ? AND is_archived = 1';

        $statement = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($statement, 'i', $id);
        mysqli_stmt_execute($statement);
        mysqli_stmt_close($statement);

        $sql = 'UPDATE monthly_inventory_category_archived_tbl
                SET restored_at = NOW(), restored_by = ?
                WHERE original_category_id = ? AND restored_at IS NULL
                ORDER BY archived_at DESC, id DESC
                LIMIT 1';

        $statement = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($statement, 'si', $actor, $id);
        mysqli_stmt_execute($statement);
        mysqli_stmt_close($statement);

        mysqli_commit($conn);
        return true;
    } catch (Throwable $error) {
        mysqli_rollback($conn);
        throw $error;
    }
}

// Get one inventory item by its ID.
function monthlyInventoryItem($id)
{
    $sql = 'SELECT * FROM monthly_inventory_tbl WHERE id = ? LIMIT 1';
    $rows = monthlyInventoryRows($sql, 'i', array($id));

    if (!empty($rows)) {
        return $rows[0];
    }

    return false;
}

// Build the common WHERE conditions used by the list and PDF report.
// Return the SQL, parameter types, and parameter values together.
function monthlyInventoryBuildFilter($id, $search)
{
    $sql = ' FROM monthly_inventory_tbl WHERE category_id = ?';
    $types = 'i';
    $values = array($id);

    if ($search !== '') {
        $sql .= ' AND (code LIKE ? OR location LIKE ? OR type LIKE ?
                  OR condition_status LIKE ? OR remarks LIKE ?)';

        $searchValue = '%' . $search . '%';
        $types .= 'sssss';

        $values[] = $searchValue;
        $values[] = $searchValue;
        $values[] = $searchValue;
        $values[] = $searchValue;
        $values[] = $searchValue;
    }

    return array(
        'sql' => $sql,
        'types' => $types,
        'values' => $values
    );
}

// Keep the original function available for any existing code that uses it.
function monthlyInventoryFilter($id, $search, &$types, &$values)
{
    $filter = monthlyInventoryBuildFilter($id, $search);
    $types = $filter['types'];
    $values = $filter['values'];

    return $filter['sql'];
}

// Get one page of inventory items and the total number of matching items.
function monthlyInventoryItemsPage($id, $search, $page, $limit)
{
    global $conn;

    $limit = max(1, (int) $limit);
    $page = max(1, (int) $page);

    $filter = monthlyInventoryBuildFilter($id, $search);

    // First, count all records that match the selected category and search.
    $countSql = 'SELECT COUNT(*) AS total' . $filter['sql'];
    $countStatement = mysqli_prepare($conn, $countSql);

    mysqli_stmt_bind_param(
        $countStatement,
        $filter['types'],
        ...$filter['values']
    );

    mysqli_stmt_execute($countStatement);
    $countResult = mysqli_stmt_get_result($countStatement);
    $countRow = mysqli_fetch_assoc($countResult);
    $total = (int) $countRow['total'];
    mysqli_stmt_close($countStatement);

    // Calculate the number of pages and keep the requested page in range.
    $pages = max(1, (int) ceil($total / $limit));
    $page = max(1, min($page, $pages));

    // Add LIMIT and OFFSET parameters to the existing filter parameters.
    $types = $filter['types'] . 'ii';
    $values = $filter['values'];
    $values[] = $limit;
    $values[] = ($page - 1) * $limit;

    $itemsSql = 'SELECT *' . $filter['sql'] . ' ORDER BY code, location, id LIMIT ? OFFSET ?';
    $items = monthlyInventoryRows($itemsSql, $types, $values);

    return array(
        'items' => $items,
        'total' => $total,
        'page' => $page,
        'pages' => $pages
    );
}

// Get all matching inventory items for the PDF report, without pagination.
function monthlyInventoryReportItems($id, $search)
{
    $filter = monthlyInventoryBuildFilter($id, $search);
    $sql = 'SELECT *' . $filter['sql'] . ' ORDER BY code, location, id';

    return monthlyInventoryRows($sql, $filter['types'], $filter['values']);
}

// Create a unique database lock name for an inventory code and category.
function monthlyInventoryCodeLockName($id, $code)
{
    $normalizedCode = mb_strtolower(trim($code), 'UTF-8');
    $lockKey = $id . '|' . $normalizedCode;

    return 'monthly_inventory_code_' . hash('sha256', $lockKey);
}

// Acquire a temporary lock before checking or saving an inventory code.
function monthlyInventoryAcquireCodeLock($id, $code)
{
    $lockName = monthlyInventoryCodeLockName($id, $code);
    $rows = monthlyInventoryRows('SELECT GET_LOCK(?, 5) AS acquired', 's', array($lockName));

    return !empty($rows) && (int) $rows[0]['acquired'] === 1;
}

// Release the temporary inventory code lock.
function monthlyInventoryReleaseCodeLock($id, $code)
{
    $lockName = monthlyInventoryCodeLockName($id, $code);
    monthlyInventoryRows('SELECT RELEASE_LOCK(?) AS released', 's', array($lockName));
}

// Check whether an inventory code is already used in the selected category.
function monthlyInventoryCodeExists($id, $code, $exclude = 0)
{
    $sql = 'SELECT id
            FROM monthly_inventory_tbl
            WHERE category_id = ?
              AND LOWER(TRIM(code)) = LOWER(?)
              AND id <> ?
            LIMIT 1';

    $values = array($id, trim($code), $exclude);
    $rows = monthlyInventoryRows($sql, 'isi', $values);

    return !empty($rows);
}

// Add a new inventory item or update an existing item.
function monthlyInventorySave($id, $category, $code, $location, $remarks, $type, $replaced, $installed, $status)
{
    global $conn;

    if ($id > 0) {
        $sql = 'UPDATE monthly_inventory_tbl
                SET code = ?, location = ?, remarks = ?, type = ?,
                    date_replaced = ?, date_installed = ?, condition_status = ?
                WHERE id = ? AND category_id = ?';

        $statement = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param(
            $statement,
            'sssssssii',
            $code,
            $location,
            $remarks,
            $type,
            $replaced,
            $installed,
            $status,
            $id,
            $category
        );
        mysqli_stmt_execute($statement);
        mysqli_stmt_close($statement);

        return $id;
    }

    $sql = 'INSERT INTO monthly_inventory_tbl
                (category_id, code, location, remarks, type, date_replaced,
                 date_installed, condition_status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)';

    $statement = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param(
        $statement,
        'isssssss',
        $category,
        $code,
        $location,
        $remarks,
        $type,
        $replaced,
        $installed,
        $status
    );
    mysqli_stmt_execute($statement);

    $newId = (int) mysqli_insert_id($conn);
    mysqli_stmt_close($statement);

    return $newId;
}

// Permanently delete an inventory item from the active inventory table.
function monthlyInventoryDelete($id, $category)
{
    global $conn;

    $sql = 'DELETE FROM monthly_inventory_tbl WHERE id = ? AND category_id = ?';
    $statement = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($statement, 'ii', $id, $category);
    mysqli_stmt_execute($statement);

    $wasDeleted = mysqli_stmt_affected_rows($statement) === 1;
    mysqli_stmt_close($statement);

    return $wasDeleted;
}

// Copy an inventory item to the archive table, then remove it from active inventory.
function monthlyInventoryArchiveItem($id, $categoryId, $actor)
{
    global $conn;

    mysqli_begin_transaction($conn);

    try {
        $item = monthlyInventoryItem($id);

        if (!$item || (int) $item['category_id'] !== $categoryId) {
            throw new RuntimeException('Inventory item unavailable.');
        }

        $sql = 'INSERT INTO monthly_inventory_archived_tbl
                    (original_inventory_id, category_id, code, location, remarks,
                     type, date_replaced, date_installed, condition_status, archived_by)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';

        $statement = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param(
            $statement,
            'iissssssss',
            $item['id'],
            $item['category_id'],
            $item['code'],
            $item['location'],
            $item['remarks'],
            $item['type'],
            $item['date_replaced'],
            $item['date_installed'],
            $item['condition_status'],
            $actor
        );
        mysqli_stmt_execute($statement);
        mysqli_stmt_close($statement);

        $sql = 'DELETE FROM monthly_inventory_tbl WHERE id = ? AND category_id = ?';
        $statement = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($statement, 'ii', $id, $categoryId);
        mysqli_stmt_execute($statement);

        if (mysqli_stmt_affected_rows($statement) !== 1) {
            mysqli_stmt_close($statement);
            throw new RuntimeException('Inventory item could not be archived.');
        }

        mysqli_stmt_close($statement);
        mysqli_commit($conn);

        return true;
    } catch (Throwable $error) {
        mysqli_rollback($conn);
        throw $error;
    }
}

// Get a page of archived inventory items, with optional category and search filters.
function monthlyInventoryArchivedItemsPage($categoryId, $search, $page, $limit)
{
    global $conn;

    $sql = ' FROM monthly_inventory_archived_tbl a
             INNER JOIN monthly_inventory_category_tbl c ON c.id = a.category_id
             WHERE a.restored_at IS NULL';

    $types = '';
    $values = array();

    if ($categoryId > 0) {
        $sql .= ' AND a.category_id = ?';
        $types .= 'i';
        $values[] = $categoryId;
    }

    if ($search !== '') {
        $sql .= ' AND (a.code LIKE ? OR a.location LIKE ? OR a.type LIKE ?
                  OR a.condition_status LIKE ? OR a.remarks LIKE ?
                  OR c.category LIKE ? OR c.branch LIKE ?)';

        $searchValue = '%' . $search . '%';
        $types .= 'sssssss';

        $values[] = $searchValue;
        $values[] = $searchValue;
        $values[] = $searchValue;
        $values[] = $searchValue;
        $values[] = $searchValue;
        $values[] = $searchValue;
        $values[] = $searchValue;
    }

    // Count all archived items that match the filters.
    $countSql = 'SELECT COUNT(*) AS total' . $sql;
    $countStatement = mysqli_prepare($conn, $countSql);

    if ($types !== '') {
        mysqli_stmt_bind_param($countStatement, $types, ...$values);
    }

    mysqli_stmt_execute($countStatement);
    $countResult = mysqli_stmt_get_result($countStatement);
    $countRow = mysqli_fetch_assoc($countResult);
    $total = (int) $countRow['total'];
    mysqli_stmt_close($countStatement);

    // Calculate the page number and offset.
    $pages = max(1, (int) ceil($total / $limit));
    $page = max(1, min($page, $pages));

    $types .= 'ii';
    $values[] = $limit;
    $values[] = ($page - 1) * $limit;

    $itemsSql = 'SELECT a.*, c.category, c.branch' . $sql
        . ' ORDER BY a.archived_at DESC, a.id DESC LIMIT ? OFFSET ?';

    $items = monthlyInventoryRows($itemsSql, $types, $values);

    return array(
        'items' => $items,
        'total' => $total,
        'page' => $page,
        'pages' => $pages
    );
}

// Restore an archived item to the active inventory table.
function monthlyInventoryRestoreItem($archiveId, $categoryId, $actor)
{
    global $conn;

    mysqli_begin_transaction($conn);

    try {
        $sql = 'SELECT *
                FROM monthly_inventory_archived_tbl
                WHERE id = ? AND category_id = ? AND restored_at IS NULL
                LIMIT 1';

        $rows = monthlyInventoryRows($sql, 'ii', array($archiveId, $categoryId));
        $item = !empty($rows) ? $rows[0] : false;

        if (!$item) {
            throw new RuntimeException('Archived inventory item unavailable.');
        }

        $category = monthlyInventoryCategory((int) $item['category_id']);

        if (!$category) {
            throw new RuntimeException('The associated inventory category is inactive.');
        }

        $codeAlreadyExists = monthlyInventoryCodeExists(
            (int) $item['category_id'],
            $item['code']
        );

        if ($codeAlreadyExists) {
            throw new RuntimeException('An active item with this code already exists in the associated category.');
        }

        $sql = 'INSERT INTO monthly_inventory_tbl
                    (id, category_id, code, location, remarks, type,
                     date_replaced, date_installed, condition_status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)';

        $statement = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param(
            $statement,
            'iisssssss',
            $item['original_inventory_id'],
            $item['category_id'],
            $item['code'],
            $item['location'],
            $item['remarks'],
            $item['type'],
            $item['date_replaced'],
            $item['date_installed'],
            $item['condition_status']
        );
        mysqli_stmt_execute($statement);
        mysqli_stmt_close($statement);

        $sql = 'UPDATE monthly_inventory_archived_tbl
                SET restored_at = NOW(), restored_by = ?
                WHERE id = ? AND restored_at IS NULL';

        $statement = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($statement, 'si', $actor, $archiveId);
        mysqli_stmt_execute($statement);
        mysqli_stmt_close($statement);

        mysqli_commit($conn);
        return $item;
    } catch (Throwable $error) {
        mysqli_rollback($conn);
        throw $error;
    }
}
