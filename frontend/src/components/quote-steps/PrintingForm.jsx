import React, { useState, useEffect } from 'react';
import axios from '../../lib/axios';
import { calculatePrinting } from '../../lib/calculatorUtils';
import { useQuoteStepSave } from '../../hooks/useQuoteStepSave';

export default function PrintingForm({ quote, item, itemIndex, onUpdate }) {
    const [printTypes, setPrintTypes] = useState([]);
    const [calculatedData, setCalculatedData] = useState(null);
    
    const { loading, saveData } = useQuoteStepSave(quote.id, onUpdate);

    // Form State
    const [selectedPrintTypeId, setSelectedPrintTypeId] = useState('');
    const [recto, setRecto] = useState(true);
    const [verso, setVerso] = useState(false);
    const [versoType, setVersoType] = useState('identical');
    
    const [inkIntensity, setInkIntensity] = useState('medium'); // light, medium, dark, custom
    const [customInk, setCustomInk] = useState(20);
    const [applat, setApplat] = useState(false);


    // Initial Data Fetch
    useEffect(() => {
        // Fetch print types
        axios.get('/print-types').then(res => {
            setPrintTypes(res.data);
        }).catch(err => console.error("Error fetching print types", err));

        // Restore state if exists
        if (item.print_data) {
            const pd = item.print_data;
            setSelectedPrintTypeId(pd.printTypeId);
            
            // Try to restore inputs if we saved them (we'll add them to save logic)
            if (pd.inputs) {
                setRecto(pd.inputs.recto);
                setVerso(pd.inputs.verso);
                setVersoType(pd.inputs.versoType);
                setInkIntensity(pd.inputs.inkIntensity);
                setCustomInk(pd.inputs.customInk);
                setApplat(pd.inputs.applat);
            }
        }
    }, [item.id, item.print_data]);

    // Calculation Effect
    useEffect(() => {
        if (!selectedPrintTypeId || !item.plates_data) {
            setCalculatedData(null);
            return;
        }

        const printType = printTypes.find(pt => pt.id == selectedPrintTypeId);
        if (!printType) return;


        const inkPerSheet = (inkIntensity === 'custom') ? Number(customInk) : 
             (inkIntensity === 'light' ? 7.5 : (inkIntensity === 'dark' ? 35 : 20));

        // Use plates distribution if available
        const platesData = item.plates_data;
       
        const results = calculatePrinting(printType, platesData, {
            inkPerSheet,
            applat,
            recto,
            verso,
            versoType,
            materialDoublePrinting: false // TODO: fetch this from product/material properly
        });

        setCalculatedData(results);

    }, [selectedPrintTypeId, recto, verso, versoType, inkIntensity, customInk, applat, item.plates_data, printTypes]);


    const handleSave = async () => {
        if (!calculatedData) return;
        
        // Save calculated data AND inputs to restore state later
        const payload = {
            ...calculatedData,
            inputs: {
                recto, verso, versoType, inkIntensity, customInk, applat
            }
        };

        await saveData('/printing', {
            item_id: item.id,
            print_data: payload
        }, "Impression enregistrée !");
    };

    if (!item.plates_data) {
        return <div className="p-8 text-center bg-yellow-50 text-yellow-800 rounded-2xl border border-yellow-200">⚠️ Veuillez d'abord valider l'étape <strong>Plaques</strong> pour configurer l'impression.</div>;
    }

    const selectedType = printTypes.find(t => t.id == selectedPrintTypeId);

    return (
        <div className="bg-white rounded-2xl shadow-xl shadow-gray-200/50 border border-gray-100 overflow-hidden flex flex-col lg:flex-row">
            
            {/* LEFT: Configuration */}
            <div className="flex-1 p-8 space-y-8 relative">
                 <div className="absolute top-0 right-0 p-4 opacity-5 pointer-events-none">
                    <svg className="w-64 h-64" viewBox="0 0 24 24" fill="currentColor"><path d="M19 8h-1V3H6v5H5c-1.66 0-3 1.34-3 3v6h4v4h12v-4h4v-6c0-1.66-1.34-3-3-3zM8 5h8v3H8V5zm8 12v2H8v-4h8v2zm2-2v-2H6v2H4v-4c0-.55.45-1 1-1h14c.55 0 1 .45 1 1v4h-2z"/></svg>
                 </div>

                {/* Print Type Selection */}
                <div>
                     <h3 className="text-gray-900 font-bold mb-4 flex items-center gap-2">
                        <span className="text-xl">🖨️</span> Machine / Type d'Impression
                    </h3>
                    <div className="relative">
                        <select 
                            className="block w-full rounded-xl border-gray-200 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-lg py-3 px-4 bg-white appearance-none cursor-pointer"
                            value={selectedPrintTypeId}
                            onChange={(e) => setSelectedPrintTypeId(e.target.value)}
                        >
                            <option value="">-- Sélectionner une machine --</option>
                            {printTypes.map(pt => (
                                <option key={pt.id} value={pt.id}>{pt.name} {pt.specification ? `(${pt.specification})` : ''}</option>
                            ))}
                        </select>
                        <div className="pointer-events-none absolute inset-y-0 right-0 flex items-center px-4 text-gray-500">
                            <svg className="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M19 9l-7 7-7-7" /></svg>
                        </div>
                    </div>
                </div>

                {selectedType && (
                    <div className="space-y-8 animate-fadeIn">
                        
                         {/* Sides Configuration */}
                        <div className="bg-gray-50 p-6 rounded-2xl border border-gray-100">
                             <h4 className="font-bold text-gray-800 mb-4 uppercase text-xs tracking-wider">Configuration des faces</h4>
                             
                             <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                                {/* Recto Toggle */}
                                {selectedType.recto && (
                                    <div className={`p-4 rounded-xl border transition-all cursor-pointer flex items-center justify-between ${recto ? 'bg-white border-blue-500 shadow-md shadow-blue-100 ring-1 ring-blue-500' : 'bg-gray-100 border-gray-200 text-gray-500'}`} onClick={() => setRecto(!recto)}>
                                        <div className="font-bold">Recto</div>
                                        <div className={`w-12 h-6 rounded-full p-1 transition-colors ${recto ? 'bg-blue-500' : 'bg-gray-300'}`}>
                                            <div className={`bg-white w-4 h-4 rounded-full shadow-sm transform transition-transform ${recto ? 'translate-x-6' : ''}`}></div>
                                        </div>
                                    </div>
                                )}
                                
                                {/* Verso Toggle */}
                                {selectedType.verso && (
                                    <div className={`p-4 rounded-xl border transition-all cursor-pointer flex items-center justify-between ${verso ? 'bg-white border-blue-500 shadow-md shadow-blue-100 ring-1 ring-blue-500' : 'bg-gray-100 border-gray-200 text-gray-500'}`} onClick={() => setVerso(!verso)}>
                                        <div className="font-bold">Verso</div>
                                        <div className={`w-12 h-6 rounded-full p-1 transition-colors ${verso ? 'bg-blue-500' : 'bg-gray-300'}`}>
                                            <div className={`bg-white w-4 h-4 rounded-full shadow-sm transform transition-transform ${verso ? 'translate-x-6' : ''}`}></div>
                                        </div>
                                    </div>
                                )}
                             </div>

                             {/* Verso Logic */}
                             {recto && verso && (
                                 <div className="mt-6 pt-6 border-t border-gray-200">
                                     <span className="block text-sm font-semibold text-gray-700 mb-3">Type de Verso</span>
                                     <div className="flex gap-4">
                                        <label className={`flex-1 cursor-pointer border rounded-xl p-3 text-center transition-all ${versoType === 'identical' ? 'bg-blue-50 border-blue-500 text-blue-700 font-bold' : 'bg-white border-gray-200 text-gray-600 hover:bg-gray-50'}`}>
                                            <input type="radio" className="sr-only" name="versoType" value="identical" checked={versoType === 'identical'} onChange={() => setVersoType('identical')} />
                                            Identique
                                        </label>
                                        <label className={`flex-1 cursor-pointer border rounded-xl p-3 text-center transition-all ${versoType === 'different' ? 'bg-blue-50 border-blue-500 text-blue-700 font-bold' : 'bg-white border-gray-200 text-gray-600 hover:bg-gray-50'}`}>
                                            <input type="radio" className="sr-only" name="versoType" value="different" checked={versoType === 'different'} onChange={() => setVersoType('different')} />
                                            Différent
                                        </label>
                                     </div>
                                 </div>
                             )}
                        </div>

                        {/* Ink & Options */}
                        <div className="bg-gray-50 p-6 rounded-2xl border border-gray-100">
                            <h4 className="font-bold text-gray-800 mb-4 uppercase text-xs tracking-wider">Encres & Finitions</h4>
                            
                            <div className="space-y-4">
                                <div>
                                    <label className="block text-sm font-medium text-gray-700 mb-1">Intensité Encre</label>
                                    <div className="relative">
                                        <select 
                                            className="block w-full rounded-xl border-gray-200 shadow-sm focus:border-blue-500 focus:ring-blue-500 py-3 px-4 bg-white"
                                            value={inkIntensity}
                                            onChange={e => setInkIntensity(e.target.value)}
                                        >
                                            <option value="light">💧 Clair (Low Coverage)</option>
                                            <option value="medium">💧💧 Moyen (Standard)</option>
                                            <option value="dark">💧💧💧 Foncé (High Coverage)</option>
                                            <option value="custom">🛠️ Personnalisé</option>
                                        </select>
                                    </div>
                                </div>
                                
                                {inkIntensity === 'custom' && (
                                     <div className="animate-fadeIn">
                                        <label className="block text-sm font-medium text-gray-700 mb-1">Consommation personnalisée (ml/plaque)</label>
                                        <input 
                                            type="number" 
                                            className="block w-full rounded-xl border-gray-200 shadow-sm focus:border-blue-500 focus:ring-blue-500 py-3 px-4"
                                            value={customInk}
                                            onChange={e => setCustomInk(e.target.value)}
                                        />
                                    </div>
                                )}

                                <div className="pt-4">
                                     <label className={`flex items-center p-4 rounded-xl border cursor-pointer transition-all ${applat ? 'bg-orange-50 border-orange-200' : 'bg-white border-gray-200 hover:bg-gray-50'}`}>
                                        <div className={`w-5 h-5 rounded border flex items-center justify-center mr-3 ${applat ? 'bg-orange-500 border-orange-500 text-white' : 'bg-white border-gray-300'}`}>
                                            {applat && <svg className="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="3" d="M5 13l4 4L19 7" /></svg>}
                                        </div>
                                        <input type="checkbox" className="sr-only" checked={applat} onChange={e => setApplat(e.target.checked)} />
                                        <div className="flex-1">
                                            <span className={`block font-bold ${applat ? 'text-orange-800' : 'text-gray-700'}`}>Applat / Fond plein</span>
                                            <span className="text-xs text-gray-500">Applique une majoration de +5% sur le coût d'impression</span>
                                        </div>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                )}
            </div>

            {/* RIGHT: Results & Actions */}
             <div className="lg:w-96 bg-gray-900 text-white p-8 flex flex-col justify-between shrink-0">
                <div>
                     <h4 className="font-bold text-lg mb-8 flex items-center gap-2">
                        <span className="w-1 h-6 bg-brand-500 rounded-full block"></span>
                        Est. Impression
                    </h4>

                    {calculatedData ? (
                        <div className="space-y-6">
                            
                            {/* Time & Ink Block */}
                            <div className="grid grid-cols-2 gap-4">
                                <div className="bg-gray-800 p-4 rounded-xl border border-gray-700">
                                    <div className="text-gray-400 text-xs uppercase mb-1">Temps</div>
                                    <div className="text-xl font-bold text-white">{Math.round(calculatedData.totalPrintTimeMinutes)} <span className="text-sm font-normal text-gray-500">min</span></div>
                                    <div className="text-xs text-gray-500 mt-1">{calculatedData.timeCost.toFixed(2)} €</div>
                                </div>
                                <div className="bg-gray-800 p-4 rounded-xl border border-gray-700">
                                    <div className="text-gray-400 text-xs uppercase mb-1">Encre</div>
                                    <div className="text-xl font-bold text-white">{(calculatedData.totalInk / 1000).toFixed(2)} <span className="text-sm font-normal text-gray-500">L</span></div>
                                    <div className="text-xs text-gray-500 mt-1">{calculatedData.inkCost.toFixed(2)} €</div>
                                </div>
                            </div>

                             {calculatedData.applatMarkupAmount > 0 && (
                                <div className="bg-orange-900/30 border border-orange-800/50 p-3 rounded-lg flex justify-between items-center text-sm text-orange-200">
                                    <span>Majoration Applat</span>
                                    <span>+{calculatedData.applatMarkupAmount.toFixed(2)} €</span>
                                </div>
                            )}

                        </div>
                    ) : (
                        <div className="p-6 text-center text-gray-500 border border-gray-700 border-dashed rounded-xl">
                            Configurez l'impression.
                        </div>
                    )}
                </div>

                 <div className="mt-8 pt-8 border-t border-gray-800">
                     {calculatedData && (
                        <div className="flex justify-between items-center text-2xl font-bold text-white mb-2">
                            <span>Total</span>
                            <span>{calculatedData.totalCost?.toFixed(2)} €</span>
                        </div>
                    )}
                    <p className="text-xs text-gray-400 text-right mb-6">Ajouté au montant final</p>
                    
                    <button 
                         onClick={handleSave}
                         disabled={loading || !calculatedData}
                        className="w-full bg-brand-600 text-white py-4 rounded-xl font-bold hover:bg-brand-500 transition-all shadow-lg shadow-brand-900/50 hover:shadow-brand-600/30 disabled:opacity-50 disabled:cursor-not-allowed transform hover:-translate-y-0.5 active:translate-y-0"
                    >
                        {loading ? 'Enregistrement...' : 'Valider Impression'}
                    </button>
                    {item.print_data && (
                         <div className="text-center mt-3">
                             <span className="inline-flex items-center text-xs font-medium text-green-400 bg-green-900/30 px-2 py-1 rounded-full">
                                 ✅ Enregistré
                             </span>
                         </div>
                    )}
                </div>
            </div>

        </div>
    );
}
