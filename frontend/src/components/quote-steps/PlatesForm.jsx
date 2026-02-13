import React, { useState, useEffect, useRef } from 'react';
import { calculatePlatesCandidates } from '../../lib/calculatorUtils';
import { useQuoteStepSave } from '../../hooks/useQuoteStepSave';

export default function PlatesForm({ quote, item, itemIndex, onUpdate }) {
    const [cuttingMode, setCuttingMode] = useState('margin'); // 'margin' | 'edge'
    
    // Calculation state
    const [candidates, setCandidates] = useState([]);
    const [selectedConfigKey, setSelectedConfigKey] = useState('best'); // 'best' | 'alt'
    const [calculatedData, setCalculatedData] = useState(null);

    const { loading: saving, saveData } = useQuoteStepSave(quote.id, onUpdate);

    const bestCanvasRef = useRef(null);
    const altCanvasRef = useRef(null);
    const isFirstRun = useRef(true);

    // Product Data derived from item
    const productData = {
        id: item.product_template_id,
        name: item.label, // or item.template.name
        width: Number(item.dimensions?.largeur || 0),
        height: Number(item.dimensions?.hauteur || 0),
        // Material info comes from template
        material: item.template?.material?.name || 'Inconnu',
        sheetWidth: Number(item.template?.material?.sheet_width || 0),
        sheetHeight: Number(item.template?.material?.sheet_height || 0),
        sheetPrice: Number(item.template?.material?.sheet_price || 0),
    };

    // Initialize state from existing plates_data if available
    useEffect(() => {
        if (item.plates_data) {
            // Only update if different to avoid loop
            if (item.plates_data.cutting_mode && item.plates_data.cutting_mode !== cuttingMode) {
                setCuttingMode(item.plates_data.cutting_mode);
            }
            if (item.plates_data.selected_config && item.plates_data.selected_config !== selectedConfigKey) {
                setSelectedConfigKey(item.plates_data.selected_config);
            }
        }
    }, [item.id]); // Strict dependency on ID only for initial load/reset

    // Run calculation whenever inputs change
    // FIX: Exploded dependencies to primitives to avoid object reference loop
    useEffect(() => {
        calculateAndDraw();
    }, [cuttingMode, item.quantity, productData.width, productData.height, productData.sheetWidth, productData.sheetHeight]);

    const calculateAndDraw = () => {
        if (!productData.width || !productData.height || !productData.sheetWidth || !productData.sheetHeight) {
            return;
        }

        const cands = calculatePlatesCandidates(productData, item.quantity, cuttingMode);
        setCandidates(cands);

        if (cands.length > 0) {
            // Slight delay to ensure canvas is rendered
            setTimeout(() => {
                 drawLayout(bestCanvasRef.current, cands[0], true);
                if (cands.length > 1) {
                    drawLayout(altCanvasRef.current, cands[1], false);
                }
            }, 50);
        } else {
            // clear canvas
            const ctx = bestCanvasRef.current?.getContext('2d');
            ctx?.clearRect(0, 0, 300, 200);
        }
    };

    // Derive calculated results based on selection
    useEffect(() => {
        if (!candidates.length) {
            setCalculatedData(null);
            return;
        }

        const best = candidates[0];
        const alt = candidates[1] || best;
        const chosen = (selectedConfigKey === 'alt') ? alt : best;

        const quantity = item.quantity || 1;
        const posesPerSheet = Number(chosen.poses || 0);
        
        if (posesPerSheet === 0) {
             setCalculatedData(null);
             return;
        }

        const sheetsNeeded = Math.ceil(quantity / posesPerSheet);
        const sheetsCost = sheetsNeeded * productData.sheetPrice;

        const data = {
            quantity,
            cutting_mode: cuttingMode,
            selected_config: selectedConfigKey,
            poses_per_sheet: posesPerSheet,
            sheets_needed: sheetsNeeded,
            sheet_price: productData.sheetPrice,
            sheets_cost: sheetsCost,
            best,
            alt,
            product: productData,
        };

        setCalculatedData(data);

    }, [candidates, selectedConfigKey, item.quantity, cuttingMode, productData.sheetPrice]); // Added missing Deps


    // Auto-save calculated data
    useEffect(() => {
        if (isFirstRun.current) {
             isFirstRun.current = false;
             return;
        }
        if (!calculatedData) return;

        // FIX: Check if data is different from what's already saved to prevent infinite loop
        const savedData = item.plates_data;
        if (savedData && 
            savedData.sheets_cost === calculatedData.sheets_cost &&
            savedData.sheets_needed === calculatedData.sheets_needed &&
            savedData.poses_per_sheet === calculatedData.poses_per_sheet &&
            savedData.cutting_mode === calculatedData.cutting_mode &&
            savedData.selected_config === calculatedData.selected_config
        ) {
            // Data matches on key metrics, skip save
            return;
        }

        const timeoutId = setTimeout(() => {
            saveData('/plates', {
                item_id: item.id,
                plates_data: calculatedData
            }, null); // Silent save
        }, 800);

        return () => clearTimeout(timeoutId);
    }, [calculatedData]);


    /* CANVAS DRAWING LOGIC */
    const drawLayout = (canvas, config, isOptimal) => {
        if (!canvas) return;
        const ctx = canvas.getContext('2d');
        const width = canvas.width;
        const height = canvas.height;
        ctx.clearRect(0, 0, width, height);

        // Scale based on sheet size
        const scaleX = (width - 20) / productData.sheetWidth;
        const scaleY = (height - 20) / productData.sheetHeight;
        const scale = Math.min(scaleX, scaleY);

        const sheetW = productData.sheetWidth * scale;
        const sheetH = productData.sheetHeight * scale;
        const offsetX = (width - sheetW) / 2;
        const offsetY = (height - sheetH) / 2;

        // Draw sheet
        ctx.fillStyle = isOptimal ? '#eff6ff' : '#f9fafb'; // blue-50 : gray-50
        ctx.fillRect(offsetX, offsetY, sheetW, sheetH);
        ctx.strokeStyle = isOptimal ? '#3b82f6' : '#9ca3af'; // blue-500 : gray-400
        ctx.lineWidth = 2;
        ctx.strokeRect(offsetX, offsetY, sheetW, sheetH);

        const hasMargins = cuttingMode === 'margin';
        const edgeMarginPx = hasMargins ? 10 * scale : 0;
        const gapPx = hasMargins ? 5 * scale : 0;

        // Usable area
        const usableX = offsetX + edgeMarginPx;
        const usableY = offsetY + edgeMarginPx;
        
        if (hasMargins) {
            ctx.strokeStyle = 'rgba(59, 130, 246, 0.2)';
            ctx.lineWidth = 1;
            ctx.setLineDash([5, 5]);
            ctx.strokeRect(usableX, usableY, sheetW - 2*edgeMarginPx, sheetH - 2*edgeMarginPx);
            ctx.setLineDash([]);
        }

        ctx.fillStyle = isOptimal ? 'rgba(59, 130, 246, 0.2)' : 'rgba(156, 163, 175, 0.2)';
        ctx.strokeStyle = isOptimal ? '#2563eb' : '#6b7280';
        ctx.lineWidth = 1;

        const drawRect = (x, y, w, h) => {
            ctx.fillRect(x, y, w, h);
            ctx.strokeRect(x, y, w, h);
        };

        // Drawing loops
        if (config.type !== "mix") {
            const cols = config.cols;
            const rows = config.rows;
            const productW = config.width * scale;
            const productH = config.height * scale;
            for (let r = 0; r < rows; r++) {
                for (let c = 0; c < cols; c++) {
                    drawRect(usableX + (c * (productW + gapPx)), usableY + (r * (productH + gapPx)), productW, productH);
                }
            }
        } else {
             const mix = config.mix;
            const main = mix.main;
            const bottom = mix.bottom;
            const right = mix.right;
            const mainW = config.width * scale;
            const mainH = config.height * scale;
            const rotW = config.height * scale;
            const rotH = config.width * scale;

            // Main
             for (let r = 0; r < main.rows; r++) {
                for (let c = 0; c < main.cols; c++) {
                    drawRect(usableX + (c * (mainW + gapPx)), usableY + (r * (mainH + gapPx)), mainW, mainH);
                }
            }
            const mainUsedW = (main.cols * mainW) + ((main.cols - 1) * gapPx);
            const mainUsedH = (main.rows * mainH) + ((main.rows - 1) * gapPx);

            // Bottom
            if (bottom && bottom.poses > 0) {
                const startX = usableX;
                const startY = usableY + mainUsedH + (main.rows > 0 ? gapPx : 0);
                for (let r = 0; r < bottom.rows; r++) {
                    for (let c = 0; c < bottom.cols; c++) {
                        drawRect(startX + (c * (rotW + gapPx)), startY + (r * (rotH + gapPx)), rotW, rotH);
                    }
                }
            }
            // Right
            if (right && right.poses > 0) {
                const startX = usableX + mainUsedW + (main.cols > 0 ? gapPx : 0);
                const startY = usableY;
                for (let r = 0; r < right.rows; r++) {
                    for (let c = 0; c < right.cols; c++) {
                        drawRect(startX + (c * (rotW + gapPx)), startY + (r * (rotH + gapPx)), rotW, rotH);
                    }
                }
            }
        }
    };


    if (!productData || !productData.width) {
        return <div className="p-8 text-center text-gray-50 italic bg-gray-50 rounded-2xl border border-dashed border-gray-300">Données dimensionnelles manquantes pour ce produit.</div>
    }

    return (
        <div className="bg-white rounded-2xl shadow-xl shadow-gray-200/50 border border-gray-100 overflow-hidden flex flex-col lg:flex-row">
            
            {/* LEFT: Configuration & Info */}
            <div className="flex-1 p-6 space-y-6 relative">
                 
                 {/* Information Block - Compacted */}
                 <div className="bg-blue-50/50 border border-blue-100 rounded-xl p-4 relative overflow-hidden flex items-center justify-between gap-4">
                    <div className="flex items-center gap-4">
                        <div className="bg-blue-100 p-2 rounded-lg text-blue-600 font-bold text-lg">📏</div>
                        <div>
                            <div className="text-gray-500 text-xs uppercase tracking-wider font-semibold">Format Fini</div>
                            <div className="font-bold text-gray-800">{productData.width} × {productData.height} mm</div>
                        </div>
                        <div className="hidden sm:block w-px h-8 bg-blue-100 mx-2"></div>
                        <div className="hidden sm:block">
                             <div className="text-gray-500 text-xs uppercase tracking-wider font-semibold">Support ({productData.sheetWidth}x{productData.sheetHeight})</div>
                            <div className="font-medium text-gray-700">{productData.material}</div>
                        </div>
                    </div>
                </div>

                {/* Cutting Mode - Compacted */}
                <div className="flex gap-4">
                     <label className={`flex-1 cursor-pointer border rounded-xl p-3 flex items-center gap-3 transition-all ${cuttingMode === 'margin' ? 'border-blue-500 bg-blue-50' : 'border-gray-200 hover:bg-gray-50'}`}>
                        <input type="radio" className="sr-only" name={`cutmode_${item.id}`} value="margin" checked={cuttingMode === 'margin'} onChange={() => setCuttingMode('margin')} />
                        <span className="w-4 h-4 rounded-full border border-blue-500 flex items-center justify-center">{cuttingMode === 'margin' && <span className="w-2 h-2 bg-blue-500 rounded-full"></span>}</span>
                        <span className="text-sm font-bold text-gray-800">Avec marges (10mm)</span>
                    </label>
                    <label className={`flex-1 cursor-pointer border rounded-xl p-3 flex items-center gap-3 transition-all ${cuttingMode === 'edge' ? 'border-blue-500 bg-blue-50' : 'border-gray-200 hover:bg-gray-50'}`}>
                        <input type="radio" className="sr-only" name={`cutmode_${item.id}`} value="edge" checked={cuttingMode === 'edge'} onChange={() => setCuttingMode('edge')} />
                        <span className="w-4 h-4 rounded-full border border-blue-500 flex items-center justify-center">{cuttingMode === 'edge' && <span className="w-2 h-2 bg-blue-500 rounded-full"></span>}</span>
                        <span className="text-sm font-bold text-gray-800">Bord à bord</span>
                    </label>
                </div>

                {/* Visualization Candidates */}
                <div className="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    {/* Best Candidate */}
                    {candidates[0] && (
                        <div 
                            className={`relative border rounded-xl overflow-hidden cursor-pointer ${selectedConfigKey === 'best' ? 'ring-2 ring-blue-500 border-transparent' : 'border-gray-200'}`}
                            onClick={() => setSelectedConfigKey('best')}
                        >
                            <div className={`p-2 text-center font-bold text-xs border-b ${selectedConfigKey === 'best' ? 'bg-blue-500 text-white' : 'bg-gray-50 text-gray-600'}`}>Solution A (Optimale)</div>
                            <div className="p-2 bg-white flex justify-center"><canvas ref={bestCanvasRef} width={240} height={160} className="w-full h-auto" /></div>
                            <div className="p-2 bg-gray-50 border-t border-gray-100 flex justify-between items-center text-xs">
                                <span className="font-medium text-gray-600">{candidates[0].type === 'mix' ? 'Mixte' : 'Grille'}</span>
                                <span className="font-bold text-blue-600 bg-blue-100 px-2 py-0.5 rounded">{candidates[0].poses} poses</span>
                            </div>
                        </div>
                    )}
                     {/* Alt Candidate */}
                     {candidates[1] && (
                        <div 
                            className={`relative border rounded-xl overflow-hidden cursor-pointer ${selectedConfigKey === 'alt' ? 'ring-2 ring-blue-500 border-transparent' : 'border-gray-200'}`}
                            onClick={() => setSelectedConfigKey('alt')}
                        >
                            <div className={`p-2 text-center font-bold text-xs border-b ${selectedConfigKey === 'alt' ? 'bg-blue-500 text-white' : 'bg-gray-50 text-gray-600'}`}>Solution B</div>
                            <div className="p-2 bg-white flex justify-center"><canvas ref={altCanvasRef} width={240} height={160} className="w-full h-auto" /></div>
                            <div className="p-2 bg-gray-50 border-t border-gray-100 flex justify-between items-center text-xs">
                                <span className="font-medium text-gray-600">{candidates[1].type === 'mix' ? 'Mixte' : 'Grille'}</span>
                                <span className="font-bold text-gray-600 bg-gray-200 px-2 py-0.5 rounded">{candidates[1].poses} poses</span>
                            </div>
                        </div>
                    )}
                </div>
            </div>

             {/* RIGHT: Results & Actions - COMPACTED */}
            <div className="lg:w-80 bg-gray-900 text-white p-6 flex flex-col justify-between shrink-0">
                <div className="space-y-6">
                    <h4 className="font-bold text-lg flex items-center gap-2 border-b border-gray-800 pb-4">
                        <span className="w-1 h-5 bg-brand-500 rounded-full block"></span>
                        Résultats
                    </h4>

                    {calculatedData ? (
                        <>
                            <div className="flex justify-between items-center">
                                <span className="text-gray-400 text-sm">Poses / plaque</span>
                                <span className="text-2xl font-bold">{calculatedData.poses_per_sheet}</span>
                            </div>
                            <div className="flex justify-between items-center">
                                <span className="text-gray-400 text-sm">Plaques nécessaires</span>
                                <span className="text-xl font-bold text-brand-400">{calculatedData.sheets_needed}</span>
                            </div>
                        </>
                    ) : (
                        <div className="text-sm text-gray-500 italic text-center py-4">Calcul en cours...</div>
                    )}
                </div>

                <div className="mt-6 pt-6 border-t border-gray-800">
                     {calculatedData && (
                        <div className="flex justify-between items-end mb-4">
                            <span className="text-sm text-gray-300">Total Matière</span>
                            <span className="text-2xl font-bold text-white">{calculatedData.sheets_cost?.toFixed(2)} €</span>
                        </div>
                    )}
                    
                    <div className="text-center">
                        {saving ? (
                           <div className="flex items-center justify-center gap-2 text-xs text-brand-400 font-medium">
                               <svg className="animate-spin h-3 w-3" viewBox="0 0 24 24"><path fill="currentColor" d="M12 4V2A10 10 0 002 12h2a8 8 0 018-8z"/></svg>
                              Sauvegarde auto...
                           </div>
                        ) : (
                             <div className="flex items-center justify-center gap-2 text-xs text-green-500 font-medium opacity-80">
                               <svg className="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M5 13l4 4L19 7"/></svg>
                              Enregistré
                           </div>
                        )}
                    </div>
                </div>
            </div>
        </div>
    );
}
