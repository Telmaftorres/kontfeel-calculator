import React, { useState, useEffect } from 'react';
import { calculateCutting } from '../../lib/calculatorUtils';
import { useQuoteStepSave } from '../../hooks/useQuoteStepSave';

export default function CuttingForm({ quote, item, itemIndex, onUpdate }) {
    const [calculatedData, setCalculatedData] = useState(null);
    const { loading, saveData } = useQuoteStepSave(quote.id, onUpdate);

    // Form inputs
    const [setupTime, setSetupTime] = useState(15); // Default setup time 15min
    const [cutType, setCutType] = useState('massicot'); // massicot, forme
    const [complexity, setComplexity] = useState('simple'); // simple, medium, complex
    
    // Restore logic
    useEffect(() => {
        if (item.cutting_data) {
            setSetupTime(item.cutting_data.setupTime || 15);
            setCutType(item.cutting_data.cutType || 'massicot');
            setComplexity(item.cutting_data.complexity || 'simple');
        }
    }, [item.id, item.cutting_data]);

    // Calculate
    useEffect(() => {
        // Need previous steps
        if (!item.plates_data) {
            setCalculatedData(null);
            return;
        }

        const quantity = item.quantity;
        const sheets = item.plates_data.sheets_needed;
        const poses = item.plates_data.poses_per_sheet;

        const results = calculateCutting({
            product: item.template, // Pass product template
            quantity,
            sheets,
            poses,
            setupTime,
            cutType,
            complexity
        });

        setCalculatedData(results);

    }, [setupTime, cutType, complexity, item.plates_data, item.quantity, item.template]);


    const handleSave = async () => {
        if (!calculatedData) return;

        const dataToSave = {
            ...calculatedData,
            setupTime,
            cutType,
            complexity
        };

        const success = await saveData(item.id, dataToSave, 'cutting');
        if (success) {
            // Optional: Move to next step or show success
        }
    };

    if (!item.plates_data) {
        return (
            <div className="bg-yellow-50 text-yellow-800 p-4 rounded-lg border border-yellow-200">
                Veuillez d'abord configurer l'étape "Tôles / Matière" pour activer le calcul de découpe.
            </div>
        );
    }

    return (
        <div className="space-y-8 animate-fade-in-up">
            <div className="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                <h3 className="text-lg font-bold text-gray-900 mb-6 flex items-center gap-2">
                    <span className="w-8 h-8 rounded-lg bg-pink-100 text-pink-600 flex items-center justify-center">
                        <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M14.121 15.536c-1.171 1.952-3.07 1.952-4.242 0-1.172-1.953-1.172-5.119 0-7.072 1.171-1.952 3.07-1.952 4.242 0M8 10.5h4m-4 3h4m9-1.5a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </span>
                    Paramètres de Découpe
                </h3>

                <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
                    {/* Cut Type */}
                    <div>
                        <label className="block text-sm font-medium text-gray-700 mb-2">Type de découpe</label>
                        <select 
                            value={cutType}
                            onChange={(e) => setCutType(e.target.value)}
                            className="w-full rounded-xl border-gray-300 shadow-sm focus:border-pink-500 focus:ring-pink-500"
                        >
                            <option value="massicot">Massicot (Rectan.)</option>
                            <option value="forme">Forme de découpe</option>
                            <option value="numerique">Découpe Numérique</option>
                        </select>
                    </div>

                    {/* Complexity */}
                    <div>
                        <label className="block text-sm font-medium text-gray-700 mb-2">Complexité</label>
                        <select 
                            value={complexity}
                            onChange={(e) => setComplexity(e.target.value)}
                            className="w-full rounded-xl border-gray-300 shadow-sm focus:border-pink-500 focus:ring-pink-500"
                        >
                            <option value="simple">Simple</option>
                            <option value="medium">Moyenne</option>
                            <option value="complex">Complexe</option>
                        </select>
                    </div>

                    {/* Setup Time */}
                    <div>
                        <label className="block text-sm font-medium text-gray-700 mb-2">Temps de calage (min)</label>
                        <input 
                            type="number"
                            value={setupTime}
                            onChange={(e) => setSetupTime(Number(e.target.value))}
                            className="w-full rounded-xl border-gray-300 shadow-sm focus:border-pink-500 focus:ring-pink-500"
                        />
                    </div>
                </div>
            </div>

            {/* Results Card */}
            {calculatedData && (
                <div className="bg-gradient-to-br from-gray-900 to-gray-800 rounded-2xl p-6 text-white shadow-xl">
                    <div className="flex justify-between items-start mb-6">
                        <div>
                            <h4 className="text-lg font-bold">Coût Découpe Estimé</h4>
                            <p className="text-gray-400 text-sm mt-1">Calcul basé sur le temps machine + temps humain</p>
                        </div>
                        <div className="text-right">
                            <div className="text-3xl font-bold text-pink-400">{calculatedData.totalCost.toFixed(2)} €</div>
                            <div className="text-sm text-gray-400">Total HT</div>
                        </div>
                    </div>

                    <div className="grid grid-cols-2 md:grid-cols-4 gap-4 pt-6 border-t border-gray-700">
                        <div>
                            <div className="text-xs text-gray-500 uppercase tracking-wider mb-1">Temps Machine</div>
                            <div className="font-mono text-lg">{calculatedData.machineTimeMinutes.toFixed(1)} min</div>
                        </div>
                        <div>
                            <div className="text-xs text-gray-500 uppercase tracking-wider mb-1">Coût Machine</div>
                            <div className="font-mono text-lg">{calculatedData.machineCost.toFixed(2)} €</div>
                        </div>
                        <div>
                            <div className="text-xs text-gray-500 uppercase tracking-wider mb-1">Main d'œuvre</div>
                            <div className="font-mono text-lg">{calculatedData.laborCost.toFixed(2)} €</div>
                        </div>
                        <div>
                            <div className="text-xs text-gray-500 uppercase tracking-wider mb-1">Setup</div>
                            <div className="font-mono text-lg">{calculatedData.setupCost.toFixed(2)} €</div>
                        </div>
                    </div>
                </div>
            )}

            <div className="flex justify-end pt-4">
                <button
                    onClick={handleSave}
                    disabled={loading || !calculatedData}
                    className="bg-pink-600 text-white px-8 py-3 rounded-xl font-bold hover:bg-pink-700 transition-all shadow-lg hover:shadow-pink-500/30 disabled:opacity-50 disabled:cursor-not-allowed flex items-center gap-2"
                >
                    {loading ? (
                        <>
                            <svg className="animate-spin h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle className="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" strokeWidth="4"></circle>
                                <path className="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            Enregistrement...
                        </>
                    ) : (
                        'Enregistrer & Continuer'
                    )}
                </button>
            </div>
        </div>
    );
}
