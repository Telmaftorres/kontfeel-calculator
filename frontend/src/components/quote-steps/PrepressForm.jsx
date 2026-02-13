import { useState, useEffect, useRef } from 'react';
import axios from '../../lib/axios';
import { useQuoteStepSave } from '../../hooks/useQuoteStepSave';

export default function PrepressForm({ quote, onUpdate }) {
    // Helper to safely parse booleans that might be 1/0/"1"/"0" from DB
    const isTrue = (val) => val === true || val === 1 || val === '1' || val === "true";

    const { saveData, loading: saving } = useQuoteStepSave(quote.id, onUpdate);

    // Initial state matching legacy logic
    const [formData, setFormData] = useState({
        // PAO
        pao_enabled: isTrue(quote.prepress_data?.pao_enabled ?? true), // Default true
        pao_hours: parseFloat(quote.prepress_data?.pao_hours) || 1,
        pao_base_rate: parseFloat(quote.prepress_data?.pao_base_rate) || 40,
        pao_margin: parseFloat(quote.prepress_data?.pao_margin) || 1.75,
        
        // Project Management
        project_enabled: isTrue(quote.prepress_data?.project_enabled ?? true), // Default true
        project_hours: parseFloat(quote.prepress_data?.project_hours) || 1,
        project_base_rate: parseFloat(quote.prepress_data?.project_base_rate) || 30,
        project_margin: parseFloat(quote.prepress_data?.project_margin) || 1.33,

        // Prototype
        proto_enabled: isTrue(quote.prepress_data?.proto_enabled ?? false), // Default false
        proto_margin: parseFloat(quote.prepress_data?.proto_margin) || 1.33,
        
        // Prototype details
        study_hours: parseFloat(quote.prepress_data?.study_hours) || 1,
        study_base_rate: parseFloat(quote.prepress_data?.study_base_rate) || 30,
        proto_material_cost: parseFloat(quote.prepress_data?.proto_material_cost) || 30,
        proto_shipping_cost: parseFloat(quote.prepress_data?.proto_shipping_cost) || 30,
    });

    const [calculations, setCalculations] = useState({});
    const isFirstRun = useRef(true);

    // Calculation logic
    useEffect(() => {
        const compute = () => {
            const round2 = (n) => Math.round((n + Number.EPSILON) * 100) / 100;
            const val = (n) => Number(n) || 0; // Helper to safely convert to number

            // PAO
            const paoCost = formData.pao_enabled 
                ? round2(val(formData.pao_hours) * val(formData.pao_base_rate) * val(formData.pao_margin))
                : 0;

            // Project
            const projectCost = formData.project_enabled
                ? round2(val(formData.project_hours) * val(formData.project_base_rate) * val(formData.project_margin))
                : 0;

            // Prototype
            let protoCost = 0;
            let studyCost = 0;
            let protoMatMarged = 0;
            let protoShipMarged = 0;

            if (formData.proto_enabled) {
                const margin = val(formData.proto_margin) || 1; 

                studyCost = round2(val(formData.study_hours) * val(formData.study_base_rate) * margin);
                protoMatMarged = round2(val(formData.proto_material_cost) * margin);
                protoShipMarged = round2(val(formData.proto_shipping_cost) * margin);
                
                protoCost = round2(studyCost + protoMatMarged + protoShipMarged);
            }

            const total = round2(paoCost + projectCost + protoCost);

            setCalculations({
                paoCost,
                projectCost,
                protoCost,
                studyCost,
                protoMatMarged,
                protoShipMarged,
                total
            });
        };

        compute();
    }, [formData]);

    // Internal change handler
    const handleChange = (field, value) => {
        setFormData(prev => ({
            ...prev,
            [field]: value
        }));
    };

    // Auto-save effect
    useEffect(() => {
        if (isFirstRun.current) {
            isFirstRun.current = false;
            return;
        }

        const timeoutId = setTimeout(() => {
            saveData('/prepress', {
                prepress_data: {
                    ...formData,
                    _calculations: calculations 
                }
            }, null); // No toast success message for auto-save to avoid spam
        }, 800); // 800ms debounce

        return () => clearTimeout(timeoutId);
    }, [formData, calculations, saveData]);

    return (
        <div className="bg-white rounded-2xl shadow-xl shadow-gray-200/50 border border-gray-100 overflow-hidden flex flex-col lg:flex-row">
             
            {/* LEFT: Configuration */}
            <div className="flex-1 p-8 space-y-8">
                
                {/* 1. PAO */}
                <div className={`transition-all duration-300 rounded-xl border ${formData.pao_enabled ? 'bg-blue-50/30 border-blue-100 ring-1 ring-blue-50' : 'bg-gray-50 border-gray-100 opacity-70 hover:opacity-100'}`}>
                    <div className="p-6">
                        <div className="flex justify-between items-center mb-6">
                            <h3 className="text-lg font-bold text-gray-900 flex items-center gap-3">
                                <span className={`w-8 h-8 rounded-lg flex items-center justify-center text-lg ${formData.pao_enabled ? 'bg-blue-100 text-blue-600' : 'bg-gray-200 text-gray-500'}`}>
                                    🎨
                                </span>
                                PAO / Design
                            </h3>
                            <label className="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" className="sr-only peer" checked={formData.pao_enabled} onChange={e => handleChange('pao_enabled', e.target.checked)} />
                                <div className="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-blue-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                            </label>
                        </div>
                        
                        <div className={`grid grid-cols-1 sm:grid-cols-3 gap-6 transition-all duration-300 ${formData.pao_enabled ? 'opacity-100 max-h-40' : 'opacity-30 max-h-40 pointer-events-none filter grayscale'}`}>
                            <div>
                                <label className="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">Temps (h)</label>
                                <div className="relative">
                                    <input 
                                        type="number" step="0.25" min="0" defaultChecked={true}
                                        className="block w-full rounded-xl border-gray-200 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-lg font-medium py-3 px-4 bg-white"
                                        value={formData.pao_hours}
                                        onChange={e => handleChange('pao_hours', parseFloat(e.target.value))}
                                    />
                                    <div className="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none text-gray-400 font-medium">h</div>
                                </div>
                            </div>
                            <div>
                                <label className="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">Taux (€/h)</label>
                                <div className="relative">
                                    <input 
                                        type="number" step="1" min="0"
                                        className="block w-full rounded-xl border-gray-200 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-lg font-medium py-3 px-4 bg-white"
                                        value={formData.pao_base_rate}
                                        onChange={e => handleChange('pao_base_rate', parseFloat(e.target.value))}
                                    />
                                    <div className="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none text-gray-400 font-medium">€</div>
                                </div>
                            </div>
                            <div>
                                <label className="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">Marge</label>
                                <input 
                                    type="number" step="0.01" min="1"
                                    className="block w-full rounded-xl border-gray-200 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-lg font-bold text-blue-600 py-3 px-4 bg-white"
                                    value={formData.pao_margin}
                                    onChange={e => handleChange('pao_margin', parseFloat(e.target.value))}
                                    placeholder="1.75"
                                />
                            </div>
                        </div>
                    </div>
                </div>

                {/* 2. Gestion de Projet */}
                <div className={`transition-all duration-300 rounded-xl border ${formData.project_enabled ? 'bg-indigo-50/30 border-indigo-100 ring-1 ring-indigo-50' : 'bg-gray-50 border-gray-100 opacity-70 hover:opacity-100'}`}>
                    <div className="p-6">
                        <div className="flex justify-between items-center mb-6">
                            <h3 className="text-lg font-bold text-gray-900 flex items-center gap-3">
                                <span className={`w-8 h-8 rounded-lg flex items-center justify-center text-lg ${formData.project_enabled ? 'bg-indigo-100 text-indigo-600' : 'bg-gray-200 text-gray-500'}`}>
                                    🗂️
                                </span>
                                Gestion de Projet
                            </h3>
                            <label className="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" className="sr-only peer" checked={formData.project_enabled} onChange={e => handleChange('project_enabled', e.target.checked)} />
                                <div className="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-indigo-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-indigo-600"></div>
                            </label>
                        </div>
                        
                        <div className={`grid grid-cols-1 sm:grid-cols-3 gap-6 transition-all duration-300 ${formData.project_enabled ? 'opacity-100 max-h-40' : 'opacity-30 max-h-40 pointer-events-none filter grayscale'}`}>
                            <div>
                                <label className="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">Temps (h)</label>
                                <div className="relative">
                                    <input 
                                        type="number" step="0.25" min="0"
                                        className="block w-full rounded-xl border-gray-200 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-lg font-medium py-3 px-4 bg-white"
                                        value={formData.project_hours}
                                        onChange={e => handleChange('project_hours', parseFloat(e.target.value))}
                                    />
                                    <div className="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none text-gray-400 font-medium">h</div>
                                </div>
                            </div>
                            <div>
                                <label className="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">Taux (€/h)</label>
                                <div className="relative">
                                    <input 
                                        type="number" step="1" min="0"
                                        className="block w-full rounded-xl border-gray-200 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-lg font-medium py-3 px-4 bg-white"
                                        value={formData.project_base_rate}
                                        onChange={e => handleChange('project_base_rate', parseFloat(e.target.value))}
                                    />
                                    <div className="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none text-gray-400 font-medium">€</div>
                                </div>
                            </div>
                            <div>
                                <label className="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">Marge</label>
                                <input 
                                    type="number" step="0.01" min="1"
                                    className="block w-full rounded-xl border-gray-200 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-lg font-bold text-indigo-600 py-3 px-4 bg-white"
                                    value={formData.project_margin}
                                    onChange={e => handleChange('project_margin', parseFloat(e.target.value))}
                                    placeholder="1.33"
                                />
                            </div>
                        </div>
                    </div>
                </div>

                 {/* 3. Prototype */}
                 <div className={`transition-all duration-300 rounded-xl border ${formData.proto_enabled ? 'bg-amber-50/30 border-amber-100 ring-1 ring-amber-50' : 'bg-gray-50 border-gray-100 opacity-70 hover:opacity-100'}`}>
                    <div className="p-6">
                        <div className="flex justify-between items-center mb-6">
                            <h3 className="text-lg font-bold text-gray-900 flex items-center gap-3">
                                <span className={`w-8 h-8 rounded-lg flex items-center justify-center text-lg ${formData.proto_enabled ? 'bg-amber-100 text-amber-600' : 'bg-gray-200 text-gray-500'}`}>
                                    🧪
                                </span>
                                Prototype
                            </h3>
                            <label className="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" className="sr-only peer" checked={formData.proto_enabled} onChange={e => handleChange('proto_enabled', e.target.checked)} />
                                <div className="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-amber-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-amber-500"></div>
                            </label>
                        </div>
                        
                        <div className={`space-y-6 transition-all duration-300 ${formData.proto_enabled ? 'opacity-100' : 'opacity-30 pointer-events-none filter grayscale'}`}>
                            
                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-6">
                                <div className="p-4 bg-white rounded-xl border border-amber-100 shadow-sm">
                                    <div className="text-sm font-bold text-gray-800 mb-4 flex items-center gap-2">
                                        📐 Bureau d'étude
                                    </div>
                                    <div className="grid grid-cols-2 gap-4">
                                        <div>
                                            <label className="block text-xs font-semibold text-gray-500 mb-1">Heures</label>
                                            <input type="number" step="0.25" value={formData.study_hours} onChange={e => handleChange('study_hours', parseFloat(e.target.value))} 
                                                className="w-full rounded-lg border-gray-200 text-sm py-2" placeholder="1" />
                                        </div>
                                        <div>
                                            <label className="block text-xs font-semibold text-gray-500 mb-1">Taux (€)</label>
                                            <input type="number" value={formData.study_base_rate} onChange={e => handleChange('study_base_rate', parseFloat(e.target.value))} 
                                                className="w-full rounded-lg border-gray-200 text-sm py-2" placeholder="30" />
                                        </div>
                                    </div>
                                </div>
                                
                                <div className="p-4 bg-white rounded-xl border border-amber-100 shadow-sm flex flex-col justify-center">
                                    <label className="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2 text-center">Marge Globale Proto</label>
                                    <input 
                                        type="number" step="0.01" min="1"
                                        className="block w-24 mx-auto text-center rounded-xl border-amber-200 shadow-sm focus:border-amber-500 focus:ring-amber-500 text-lg font-bold text-amber-600 py-2 px-3 bg-amber-50"
                                        value={formData.proto_margin}
                                        onChange={e => handleChange('proto_margin', parseFloat(e.target.value))}
                                        placeholder="1.33"
                                    />
                                </div>
                            </div>

                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-6">
                                <div>
                                    <label className="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">📦 Matière + Étui (€)</label>
                                    <div className="relative">
                                        <input type="number" step="1" value={formData.proto_material_cost} onChange={e => handleChange('proto_material_cost', parseFloat(e.target.value))} 
                                            className="block w-full rounded-xl border-gray-200 shadow-sm focus:border-amber-500 focus:ring-amber-500 text-lg font-medium py-3 px-4 bg-white" placeholder="30" />
                                         <div className="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none text-gray-400 font-medium">€</div>
                                    </div>
                                </div>
                                <div>
                                    <label className="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">🚚 Envoi (€)</label>
                                    <div className="relative">
                                        <input type="number" step="1" value={formData.proto_shipping_cost} onChange={e => handleChange('proto_shipping_cost', parseFloat(e.target.value))} 
                                            className="block w-full rounded-xl border-gray-200 shadow-sm focus:border-amber-500 focus:ring-amber-500 text-lg font-medium py-3 px-4 bg-white" placeholder="30" />
                                        <div className="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none text-gray-400 font-medium">€</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            {/* RIGHT: Summary Card */}
            <div className="lg:w-96 bg-gray-900 text-white p-8 flex flex-col justify-between shrink-0">
                <div>
                    <h4 className="font-bold text-lg mb-8 flex items-center gap-2">
                        <span className="w-1 h-6 bg-brand-500 rounded-full block"></span>
                        Résumé
                    </h4>
                    
                    <div className="space-y-6">
                        <div className={`p-4 rounded-xl border transition-all ${formData.pao_enabled ? 'bg-gray-800 border-gray-700' : 'bg-gray-800/30 border-gray-800 text-gray-500'}`}>
                            <div className="flex justify-between items-center mb-1">
                                <span className="font-medium">PAO / Design</span>
                                <span className={`font-bold ${formData.pao_enabled ? 'text-white' : 'text-gray-600'}`}>{calculations.paoCost?.toFixed(2)} €</span>
                            </div>
                            {formData.pao_enabled && <div className="text-xs text-gray-400">{formData.pao_hours}h × {formData.pao_base_rate}€ × {formData.pao_margin}</div>}
                        </div>

                        <div className={`p-4 rounded-xl border transition-all ${formData.project_enabled ? 'bg-gray-800 border-gray-700' : 'bg-gray-800/30 border-gray-800 text-gray-500'}`}>
                            <div className="flex justify-between items-center mb-1">
                                <span className="font-medium">Gestion Projet</span>
                                <span className={`font-bold ${formData.project_enabled ? 'text-white' : 'text-gray-600'}`}>{calculations.projectCost?.toFixed(2)} €</span>
                            </div>
                            {formData.project_enabled && <div className="text-xs text-gray-400">{formData.project_hours}h × {formData.project_base_rate}€ × {formData.project_margin}</div>}
                        </div>

                        <div className={`p-4 rounded-xl border transition-all ${formData.proto_enabled ? 'bg-gray-800 border-gray-700' : 'bg-gray-800/30 border-gray-800 text-gray-500'}`}>
                            <div className="flex justify-between items-start mb-1">
                                <span className="font-medium">Prototype</span>
                                <span className={`font-bold ${formData.proto_enabled ? 'text-white' : 'text-gray-600'}`}>{calculations.protoCost?.toFixed(2)} €</span>
                            </div>
                            {formData.proto_enabled && (
                                <div className="text-xs text-gray-400 mt-2 space-y-1 pt-2 border-t border-gray-700/50">
                                    <div className="flex justify-between"><span>Bureau d'étude</span> <span>{calculations.studyCost?.toFixed(2)}€</span></div>
                                    <div className="flex justify-between"><span>Matière</span> <span>{calculations.protoMatMarged?.toFixed(2)}€</span></div>
                                    <div className="flex justify-between"><span>Envoi</span> <span>{calculations.protoShipMarged?.toFixed(2)}€</span></div>
                                </div>
                            )}
                        </div>
                    </div>
                </div>

                <div className="mt-8 pt-8 border-t border-gray-800">
                    <div className="flex justify-between items-center text-2xl font-bold text-white mb-2">
                        <span>Total</span>
                        <span>{calculations.total?.toFixed(2)} €</span>
                    </div>
                    <p className="text-xs text-gray-400 text-right mb-6">Ajouté au montant final</p>
                    
                    <div className="flex items-center justify-center space-x-2 text-sm text-gray-500">
                        {saving ? (
                           <>
                           <svg className="animate-spin h-4 w-4 text-brand-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle className="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" strokeWidth="4"></circle>
                                <path className="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <span>Sauvegarde auto...</span>
                           </>
                        ) : (
                            <span className="text-green-500 flex items-center gap-1">
                                <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M5 13l4 4L19 7" /></svg>
                                Enregistré
                            </span>
                        )}
                    </div>
                </div>
            </div>
        </div>
    );
}
