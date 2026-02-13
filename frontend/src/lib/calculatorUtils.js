// ==========================================
// CENTRALIZED CALCULATOR LOGIC
// ==========================================

// Constants (Hardcoded for now, should come from DB/Config later)
const RATES = {
    machine_hourly_rate: 65, // €/h
    labor_hourly_rate: 45,   // €/h
    setup_hourly_rate: 50,   // €/h
};

/**
 * Calculate Cutting Costs
 */
export function calculateCutting(platesData, options = {}) {
    if (!platesData) return null;

    const {
        setupMinutes = 15, // Default setup time
        cutType = 'coupant', // 'coupant' | 'coupant-rainant'
        complexity = 'simple',
        // manualPerimeter = 0, // if manually overridden
    } = options;

    // Product Data - SAFELY ACCESSED
    const product = platesData.product || {};
    const quantity = Number(platesData.quantity) || 0;
    const sheets = Number(platesData.sheets_needed) || 0;
    
    // Mode V1: Precise time per sheet from product definition
    const templateCutTimeSeconds = Number(product.cut_time_per_sheet_seconds || 0);

    let machineTimeMinutes = 0;
    let machineCost = 0;
    let laborCost = 0;
    let setupCost = 0;
    let totalCost = 0;
    let mode = 'V2';

    // === MODE V1: Precise ===
    if (templateCutTimeSeconds > 0) {
        mode = 'V1';
        const perSheetMin = templateCutTimeSeconds / 60;
        
        // Distribution logic
        const distribution = platesData.distribution || {};
        const hasDistribution = !!distribution.poses_per_sheet;
        const lastIsFull = hasDistribution ? distribution.last_sheet_is_full : true;
        
        if (hasDistribution && !lastIsFull) {
             const fullSheetsCount = Number(distribution.full_sheets_count) || 0;
             machineTimeMinutes = (fullSheetsCount * perSheetMin);
             // Add last sheet time
             machineTimeMinutes += perSheetMin; 
        } else {
            machineTimeMinutes = sheets * perSheetMin;
        }

    } else {
        // === MODE V2: Generic Estimation (Fallback) ===
        const width = Number(platesData.dimensions?.largeur || 0);
        const height = Number(platesData.dimensions?.hauteur || 0);
        
        if (width > 0 && height > 0) {
            const perimeter = (width + height) * 2 / 1000; // meters
            let speedMetersPerMin = 10; // default speed

            if (complexity === 'medium') speedMetersPerMin = 5;
            if (complexity === 'complex') speedMetersPerMin = 2; // slow

            const timePerItem = (perimeter / speedMetersPerMin);
            machineTimeMinutes = timePerItem * quantity; 
        } else {
            // Fallback if no dimensions (should not happen)
            machineTimeMinutes = quantity * 0.5; // 30s per item default
        }
    }

    // Add Setup Time
    const totalUserTimeVal = Number(setupMinutes);
    const totalMachineTimeVal = machineTimeMinutes;

    // Costs
    machineCost = (totalMachineTimeVal / 60) * RATES.machine_hourly_rate;
    laborCost = (totalUserTimeVal / 60) * RATES.labor_hourly_rate; 
    setupCost = (Number(setupMinutes) / 60) * RATES.setup_hourly_rate;

    totalCost = machineCost + laborCost + setupCost;

    return {
        machineTimeMinutes: totalMachineTimeVal,
        machineCost,
        laborCost,
        setupCost,
        totalCost,
        mode
    };
}

export function getMaterialType(product) {
    if (!product) return 'PVC';
    const matName = product.material?.name?.toLowerCase() || '';
    const prodName = product.name?.toLowerCase() || '';
    
    if (matName.includes('carton') || prodName.includes('carton')) return 'CARTON';
    return 'PVC'; 
}

export function calculatePrepress(data) {
    let total = 0;
    if (data.pao_enabled) total += (Number(data.pao_time) || 0) * (Number(data.pao_rate) || 40);
    if (data.project_enabled) total += (Number(data.project_time) || 0) * (Number(data.project_rate) || 30);
    if (data.proto_enabled) total += (Number(data.proto_be_time) || 0) * (Number(data.proto_be_rate) || 30) + (Number(data.proto_mat_cost) || 0) + (Number(data.proto_ship_cost) || 0);
    return total;
}

export function calculatePlates(product, quantity, dimensions) {
    if (!product || !dimensions) return null;
    const sheetW = Number(product.material?.sheet_width || 2440);
    const sheetH = Number(product.material?.sheet_height || 1220);
    const margin = 10;
    const poseW = Number(dimensions.largeur) + margin;
    const poseH = Number(dimensions.hauteur) + margin;
    const cols = Math.floor(sheetW / poseW);
    const rows = Math.floor(sheetH / poseH);
    const posesPerSheet = Math.max(1, cols * rows);
    const totalPoses = Number(quantity);
    const sheetsNeeded = Math.ceil(totalPoses / posesPerSheet);
    const sheetPrice = Number(product.material?.sheet_price || 0);
    const costMaterial = sheetsNeeded * sheetPrice;

    return {
        sheet_width: sheetW, sheet_height: sheetH, poses_per_sheet: posesPerSheet,
        sheets_needed: sheetsNeeded, total_material_cost: costMaterial,
        material_name: product.material?.name || 'Inconnu',
        product: product, quantity: quantity, dimensions: dimensions,
        distribution: { poses_per_sheet: posesPerSheet, full_sheets_count: Math.floor(totalPoses / posesPerSheet), last_sheet_is_full: (totalPoses % posesPerSheet === 0) }
    };
}

export function calculatePrinting(printType, platesData, options = {}) {
    if (!platesData || !printType) return null;

    const {
        recto = true,
        verso = false,
        // versoType removed
        inkPerSheet = 20, // ml
        applat = false,
        hourlyRate = 60 // €/h
    } = options;

    const sheets = Number(platesData.sheets_needed) || 0;
    
    // 1. Setup Time & Cost
    let setupTimeMinutes = 15;
    
    // Logic unified: Verso ALWAYS adds setup time (drying/flipping/registration)
    if (verso) {
         setupTimeMinutes += 15; // +15min for back side setup/drying
    }
    
    // 2. Run Time & Cost
    // Speed based on print type (mock)
    let speedSheetsPerHour = 500; // default
    if (printType.id === 'offset') speedSheetsPerHour = 3000;
    if (printType.id === 'digital') speedSheetsPerHour = 1000;
    
    // Total impressions (passes)
    let totalPasses = sheets;
    if (verso) totalPasses *= 2; // Real double pass

    // Ensure run time is at least 1 minute per pass to avoid "0.00" effect on small qtys
    let runTimeMinutes = (totalPasses / speedSheetsPerHour) * 60;
    if (runTimeMinutes < 1 && totalPasses > 0) runTimeMinutes = 1; 

    // If verso, slow down run speed slightly (registration time)
    if (verso) runTimeMinutes *= 1.1;

    const totalPrintTimeMinutes = setupTimeMinutes + runTimeMinutes;
    const timeCost = (totalPrintTimeMinutes / 60) * hourlyRate;

    // 3. Ink Cost
    const inkPricePerLiter = 40; 
    const totalInkLiters = (totalPasses * inkPerSheet) / 1000;
    const inkCost = totalInkLiters * inkPricePerLiter;

    // 4. Applat Markup
    let applatMarkupAmount = 0;
    let basePrintCost = timeCost + inkCost;
    if (applat) {
        applatMarkupAmount = basePrintCost * 0.05;
    }

    const totalCost = basePrintCost + applatMarkupAmount;

    return {
        printType,
        sheets,
        totalPasses,
        totalPrintTimeMinutes,
        timeCost,
        totalInk: totalInkLiters * 1000, // in ml
        inkCost,
        applatMarkupAmount,
        totalCost,
        costPerSheet: sheets > 0 ? totalCost / sheets : 0
    };
}

export function calculatePlatesCandidates(product, quantity, mode='margin') {
    // Basic implementation for now, should be expanded
    if (!product || !product.width || !product.height) return [];

    const margin = mode === 'margin' ? 10 : 0;
    const poseW = product.width + margin;
    const poseH = product.height + margin;
    
    const sheetW = product.sheetWidth;
    const sheetH = product.sheetHeight;

    // 1. Simple Grid
    const cols = Math.floor(sheetW / poseW);
    const rows = Math.floor(sheetH / poseH);
    const poses = cols * rows;

    return [
        { type: 'grid', cols, rows, poses, width: poseW, height: poseH }
    ];
}

export function mixLabel(candidate) {
    if (!candidate) return '';
    return `${candidate.poses} poses (${candidate.cols}x${candidate.rows})`;
}

export function calculateFinishing(platesData, options = []) {
    let total = 0;
    const details = [];
    options.forEach(opt => {
        const cost = 15; 
        total += cost;
        details.push({ name: 'Finition standard', cost });
    });
    return { totalFinishingCost: total, details };
}
