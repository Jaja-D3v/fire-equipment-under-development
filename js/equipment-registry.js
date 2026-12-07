const equipmentRegistry = {

    // this is for fire extinguisher
    FE: {
        name: "Fire Extinguisher",
        prefix: "FE-",
        lookupAction: "getFeInfo",
        modalId: "inspectionChecklistModal"
    },

    // this is for chemical spill kit 
    CSK: {
        name: "Chemical Spill Kit",
        prefix: "CSK-",
        lookupAction: "getChemicalSpillKitInfo",
        modalId: "spillKitChecklistModal"
    },

    // Daily Inspection location QR codes are manually assigned with FP- values.
    DAILY: {
        name: "Daily Inspection",
        prefix: "FP-",
        lookupAction: "getDailyInspectionInfo",
        modalId: "dailyInspectionChecklistModal"
    }
};
