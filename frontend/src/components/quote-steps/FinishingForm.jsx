import React, { useState, useEffect, useRef } from 'react';
import axios from '../../lib/axios';
import { calculateFinishing } from '../../lib/calculatorUtils';
import { useQuoteStepSave } from '../../hooks/useQuoteStepSave';

export default function FinishingForm({ quote, item, onUpdate }) {
    const { loading, saveData } = useQuoteStepSave(quote.id, onUpdate);
    
    // Form State
    const [packagingMode, setPackagingMode] = useState('kit');
    const [kitsCount, setKitsCount] = useState(1);
    
    const [finishingInputMode, setFinishingInputMode] = useState('per_plv'); // 'per_plv' | 'total'
    const [minutesPerPlv, setMinutesPerPlv] = useState(0);
    const [totalMinutesInput, setTotalMinutesInput] = useState(0);
    
    const [consumablesList, setConsumablesList] = useState([]); // Array of added items { id, name, type, unit_price, qty_per_plv }

    // Search State
    const [searchQuery, setSearchQuery] = useState('');
    const [searchResults, setSearchResults] = useState([]);
    const [searchType, setSearchType] = useState('packaging'); // 'packaging' | 'consumable'
    const [isSearching, setIsSearching] = useState(false);
    
    // Calculated Data
    const [calculatedData, setCalculatedData] = useState(null);

    // Initial Load
    useEffect(() => {
        // Load from quote data if exists
        const labor = quote.labor_data;
        const pack = quote.packaging_data; // used for saved items in legacy
        const cons = quote.consumables_data;

        if (labor) {
            if (labor.packaging) {
                setPackagingMode(labor.packaging.mode || 'kit');
                setKitsCount(labor.packaging.kitsCount || 1);
            }
            if (labor.finishing) {
                setFinishingInputMode(labor.finishing.inputMode || 'per_plv');
                setMinutesPerPlv(labor.finishing.minutesPerPlv || 0);
                setTotalMinutesInput(labor.finishing.totalMinutesInput || 0);
            }
        }

        // Restore consumables lists (packaging items + consumables items)
        const items = [];
        if (pack?.items) items.push(...pack.items.map(i => ({ ...i, type: 'packaging' })));
        if (cons?.items) items.push(...cons.items.map(i => ({ ...i, type: 'consumable' })));
        setConsumablesList(items);

    }, [quote]);

    // Search Effect
    useEffect(() => {
        const delayDebounceFn = setTimeout(async () => {
             if (searchQuery.length < 2) {
                setSearchResults([]);
                return;
            }
            setIsSearching(true);
            try {
                // Mock search if API not ready or use real one
                const res = await axios.get('/consumables', {
                    params: { q: searchQuery, type: searchType }
                });
                setSearchResults(res.data);
            } catch (err) {
                console.error("Search error", err);
                // Fallback mock for demo if API fails
                 setSearchResults([
                    { id: 1, name: 'Caisse Américaine 30x40', format: '300x400x200', unit_price: 1.50, type: searchType },
                    { id: 2, name: 'Chaterton', format: 'Rouleau', unit_price: 2.50, type: searchType },
                ]); 
            } finally {
                setIsSearching(false);
            }
        }, 300);

        return () => clearTimeout(delayDebounceFn);
    }, [searchQuery, searchType]);


    // Calculation Effect
    useEffect(() => {
        const laborData = {
            inputMode: finishingInputMode,
            minutesPerPlv,
            totalMinutesInput
        };
        const packagingData = {
            mode: packagingMode,
            kitsCount
        };

        const result = calculateFinishing(quote, laborData, packagingData, consumablesList);
        setCalculatedData(result);

    }, [packagingMode, kitsCount, finishingInputMode, minutesPerPlv, totalMinutesInput, consumablesList, quote]);


    const handleAddConsumable = (item, qtyPerPlv = 1) => {
        setConsumablesList([...consumablesList, { ...item, qty_per_plv: qtyPerPlv, type: searchType }]);
        setSearchQuery('');
        setSearchResults([]);
    };

    const handleRemoveConsumable = (index) => {
        const newList = [...consumablesList];
        newList.splice(index, 1);
        setConsumablesList(newList);
    };

    const handleUpdateQty = (index, qty) => {
        const newList = [...consumablesList];
        newList[index].qty_per_plv = parseFloat(qty);
        setConsumablesList(newList);
    };

    const handleSave = async () => {
        // Split list back into categories
        const packItems = consumablesList.filter(i => i.type === 'packaging');
        const consItems = consumablesList.filter(i => i.type === 'consumable');

        const payload = {
            labor: {
                packaging: {
                    mode: packagingMode,
                    kitsCount: (packagingMode === 'kit') ? kitsCount : null,
                    minutes: calculatedData?.packagingMinutes
                },
                finishing: {
                    inputMode: finishingInputMode,
                    minutesPerPlv: (finishingInputMode === 'per_plv') ? minutesPerPlv : null,
                    totalMinutesInput: (finishingInputMode === 'total') ? totalMinutesInput : null,
                    minutes: calculatedData?.finishingMinutes
                },
                hours: calculatedData?.totalHours,
                cost: calculatedData?.laborCost
            },
            packaging: {
                items: packItems,
                cost: calculatedData?.packagingCost
            },
            consumables: {
                items: consItems,
                cost: calculatedData?.consumablesCost
            }
        };

        await saveData('/finishing', {
            labor: payload.labor,
            packaging: payload.packaging,
            consumables: payload.consumables
        }, "Façonnage enregistré !");
    };


    return (
        <div className="bg-white rounded-2xl shadow-xl shadow-gray-200/50 border border-gray-100 overflow-hidden flex flex-col lg:flex-row">
            
            {/* LEFT: Inputs */}
            <div className="flex-1 p-8 space-y-8 relative">
                <div className="absolute top-0 right-0 p-4 opacity-5 pointer-events-none">
                    <svg className="w-64 h-64" viewBox="0 0 24 24" fill="currentColor"><path d="M20 2H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h4v3c0 .55.45 1 1 1h6c.55 0 1-.45 1-1v-3h4c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2zm0 14H4V4h16v12z"/></svg>
                </div>

                {/* 1. Conditionnement */}
                <div>
                     <h3 className="text-gray-900 font-bold mb-4 flex items-center gap-2">
                        <span className="text-xl">📦</span> Conditionnement
                    </h3>
                    
                    <div className="grid grid-cols-3 gap-4 mb-4">
                         {[
                             { value: 'kit', label: 'Kit unitaire', icon: '🎁', desc: '1 min / kit' },
                             { value: 'palette', label: 'Sur palette', icon: '🏗️', desc: '30 sec / PLV' },
                             { value: 'etui', label: 'Étui unitaire', icon: '✉️', desc: '30 sec / PLV' },
                         ].map((opt) => (
                             <div 
                                key={opt.value}
                                onClick={() => setPackagingMode(opt.value)}
                                className={`cursor-pointer border rounded-2xl p-4 flex flex-col items-center justify-center bg-white transition-all text-center h-full ${packagingMode === opt.value ? 'border-blue-500 ring-1 ring-blue-500 bg-blue-50/50' : 'border-gray-200 hover:border-blue-300 hover:shadow-md'}`}
                            >
                                <span className="text-2xl mb-2">{opt.icon}</span>
                                <span className="font-bold text-gray-800 text-sm">{opt.label}</span>
                                <span className="text-xs text-gray-500 mt-1">{opt.desc}</span>
                            </div>
                         ))}
                    </div>

                    {packagingMode === 'kit' && (
                        <div className="bg-blue-50 p-4 rounded-xl border border-blue-100 flex items-center gap-4 animate-fadeIn">
                             <span className="bg-white p-2 rounded-full shadow-sm text-xl">🔢</span>
                             <div className="flex-1">
                                <label className="block text-sm font-bold text-blue-900 mb-1">Nombre de kits / cartons</label>
                                <div className="flex items-center gap-2">
                                     <input 
                                        type="number" 
                                        min="1"
                                        className="block flex-1 rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                        value={kitsCount}
                                        onChange={e => setKitsCount(Number(e.target.value))}
                                    />
                                    <span className="text-sm text-blue-800 font-medium">unités</span>
                                </div>
                             </div>
                        </div>
                    )}
                </div>

                {/* 2. Façonnage Manuel */}
                <div className="pt-6 border-t border-gray-100">
                    <h3 className="text-gray-900 font-bold mb-4 flex items-center gap-2">
                        <span className="text-xl">🙌</span> Façonnage Manuel
                    </h3>
                    
                    <div className="bg-gray-50 p-6 rounded-2xl border border-gray-100 space-y-4">
                         <div className="flex gap-4 mb-2">
                            <label className={`flex-1 cursor-pointer flex items-center gap-2 p-3 rounded-xl border transition-all ${finishingInputMode === 'per_plv' ? 'bg-white border-blue-500 shadow-sm' : 'bg-transparent border-transparent hover:bg-gray-200'}`}>
                                <input type="radio" value="per_plv" checked={finishingInputMode === 'per_plv'} onChange={() => setFinishingInputMode('per_plv')} className="text-blue-600 focus:ring-blue-500" />
                                <span className="font-bold text-gray-700">Temps par PLV</span>
                            </label>
                            <label className={`flex-1 cursor-pointer flex items-center gap-2 p-3 rounded-xl border transition-all ${finishingInputMode === 'total' ? 'bg-white border-blue-500 shadow-sm' : 'bg-transparent border-transparent hover:bg-gray-200'}`}>
                                <input type="radio" value="total" checked={finishingInputMode === 'total'} onChange={() => setFinishingInputMode('total')} className="text-blue-600 focus:ring-blue-500" />
                                <span className="font-bold text-gray-700">Temps Global</span>
                            </label>
                         </div>

                        {finishingInputMode === 'per_plv' ? (
                             <div className="animate-fadeIn">
                                 <div className="relative">
                                    <input 
                                        type="number" 
                                        step="0.1"
                                        className="block w-full rounded-xl border-gray-200 shadow-sm focus:border-blue-500 focus:ring-blue-500 py-3 px-4 text-lg"
                                        placeholder="0.0"
                                        value={minutesPerPlv}
                                        onChange={e => setMinutesPerPlv(Number(e.target.value))}
                                    />
                                     <div className="pointer-events-none absolute inset-y-0 right-0 flex items-center px-4 text-gray-500 font-medium bg-gray-100 rounded-r-xl border-l border-gray-200">
                                        minutes / unité
                                    </div>
                                </div>
                            </div>
                        ) : (
                             <div className="animate-fadeIn">
                                <div className="relative">
                                    <input 
                                        type="number" 
                                        step="1"
                                        className="block w-full rounded-xl border-gray-200 shadow-sm focus:border-blue-500 focus:ring-blue-500 py-3 px-4 text-lg"
                                        placeholder="0"
                                        value={totalMinutesInput}
                                        onChange={e => setTotalMinutesInput(Number(e.target.value))}
                                    />
                                     <div className="pointer-events-none absolute inset-y-0 right-0 flex items-center px-4 text-gray-500 font-medium bg-gray-100 rounded-r-xl border-l border-gray-200">
                                        minutes au total
                                    </div>
                                </div>
                            </div>
                        )}
                         <p className="text-xs text-gray-500 italic px-1">
                            Main d'œuvre supplémentaire (collage, montage, insertion...). Taux horaire standard appliqué.
                        </p>
                    </div>
                </div>

                {/* 3. Achats / Consommables */}
                 <div className="pt-6 border-t border-gray-100">
                    <h3 className="text-gray-900 font-bold mb-4 flex items-center gap-2">
                        <span className="text-xl">🛒</span> Achats & Fournitures
                    </h3>

                    <div className="relative mb-4">
                        <div className="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <svg className="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        </div>
                        <input 
                            type="text" 
                            className="block w-full pl-10 pr-20 py-3 border-gray-200 rounded-xl focus:ring-blue-500 focus:border-blue-500 shadow-sm"
                            placeholder="Rechercher emballage, scotch, colle..."
                            value={searchQuery}
                            onChange={(e) => setSearchQuery(e.target.value)}
                        />
                         <div className="absolute inset-y-0 right-0 flex items-center">
                            <select 
                                className="h-full py-0 pl-2 pr-7 border-transparent bg-transparent text-gray-500 sm:text-sm rounded-md focus:ring-blue-500 focus:border-blue-500 cursor-pointer"
                                value={searchType}
                                onChange={e => setSearchType(e.target.value)}
                            >
                                <option value="packaging">Emballage</option>
                                <option value="consumable">Conso</option>
                            </select>
                        </div>

                         {/* Search Results */}
                         {searchResults.length > 0 && (
                            <div className="absolute z-10 w-full bg-white border border-gray-100 rounded-xl shadow-xl mt-2 max-h-60 overflow-y-auto ring-1 ring-black ring-opacity-5">
                                {searchResults.map(item => (
                                    <div 
                                        key={item.id}
                                        className="px-4 py-3 hover:bg-blue-50 cursor-pointer border-b border-gray-50 last:border-0 flex justify-between items-center group"
                                        onClick={() => handleAddConsumable(item)}
                                    >
                                        <div>
                                            <div className="text-sm font-bold text-gray-900 group-hover:text-blue-700">{item.name}</div>
                                            {item.format && <div className="text-xs text-gray-500">{item.format}</div>}
                                        </div>
                                        <div className="font-bold text-blue-600 bg-blue-50 px-2 py-1 rounded-lg group-hover:bg-white text-sm">
                                            {Number(item.unit_price).toFixed(2)} €
                                        </div>
                                    </div>
                                ))}
                            </div>
                        )}
                    </div>

                    {/* Added Items List */}
                    <div className="space-y-3">
                         {consumablesList.map((item, idx) => (
                            <div key={idx} className="flex items-center bg-white p-3 rounded-xl border border-gray-200 shadow-sm">
                                <div className={`w-10 h-10 rounded-lg flex items-center justify-center mr-3 ${item.type === 'packaging' ? 'bg-orange-100 text-orange-600' : 'bg-purple-100 text-purple-600'}`}>
                                    {item.type === 'packaging' ? '📦' : '💧'}
                                </div>
                                <div className="flex-1">
                                    <div className="font-bold text-gray-800 text-sm">{item.name}</div>
                                    <div className="text-xs text-gray-500">{Number(item.unit_price).toFixed(2)} € / unité</div>
                                </div>
                                <div className="flex items-center gap-2 bg-gray-50 p-1 rounded-lg">
                                    <input 
                                        type="number" 
                                        className="w-16 text-center text-sm border-none bg-transparent focus:ring-0 font-bold p-1"
                                        value={item.qty_per_plv}
                                        onChange={(e) => handleUpdateQty(idx, e.target.value)}
                                        step="0.1"
                                    />
                                    <span className="text-xs text-gray-400 pr-2">/ PLV</span>
                                </div>
                                <button
                                    onClick={() => handleRemoveConsumable(idx)}
                                    className="ml-2 w-8 h-8 flex items-center justify-center text-red-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition-colors"
                                >
                                    ✕
                                </button>
                            </div>
                        ))}
                        {consumablesList.length === 0 && (
                            <div className="text-center py-6 text-gray-400 italic text-sm border-2 border-dashed border-gray-100 rounded-xl">
                                Aucun achat complémentaire (emballage ou fourniture) ajouté.
                            </div>
                        )}
                    </div>

                 </div>

            </div>

             {/* RIGHT: Results */}
             <div className="lg:w-96 bg-gray-900 text-white p-8 flex flex-col justify-between shrink-0">
                  <div>
                     <h4 className="font-bold text-lg mb-8 flex items-center gap-2">
                        <span className="w-1 h-6 bg-brand-500 rounded-full block"></span>
                        Est. Finitions
                    </h4>

                     {calculatedData ? (
                        <div className="space-y-6">
                            
                            {/* Time Block */}
                             <div className="bg-gray-800 rounded-xl p-5 border border-gray-700">
                                <div className="text-gray-400 text-xs uppercase mb-2 font-bold tracking-wider">Temps & Main d'œuvre</div>
                                <div className="flex justify-between items-end mb-1">
                                    <span className="text-3xl font-bold text-white">{calculatedData.totalHours.toFixed(2)} <span className="text-sm font-normal text-gray-500">h</span></span>
                                    <span className="text-brand-400 font-bold">{calculatedData.laborCost.toFixed(2)} €</span>
                                </div>
                                <div className="w-full bg-gray-700 rounded-full h-1.5 mt-2 overflow-hidden">
                                     <div className="bg-brand-500 h-1.5 rounded-full" style={{ width: `${Math.min((calculatedData.finishingMinutes / (calculatedData.totalHours * 60)) * 100, 100)}%` }}></div>
                                </div>
                                
                                <div className="mt-3 flex justify-between text-xs text-gray-500">
                                    <span>Conditionnement: {calculatedData.packagingMinutes.toFixed(0)} min</span>
                                    <span>Façonnage: {calculatedData.finishingMinutes.toFixed(0)} min</span>
                                </div>
                            </div>

                            {/* Purchases Block */}
                            <div className="bg-gray-800 rounded-xl p-5 border border-gray-700">
                                <div className="text-gray-400 text-xs uppercase mb-2 font-bold tracking-wider">Achats (Matériel)</div>
                                <div className="space-y-2">
                                     <div className="flex justify-between items-center">
                                        <span className="text-sm text-gray-300">Emballages</span>
                                        <span className="font-mono text-white">{calculatedData.packagingCost.toFixed(2)} €</span>
                                    </div>
                                    <div className="flex justify-between items-center">
                                        <span className="text-sm text-gray-300">Fournitures</span>
                                        <span className="font-mono text-white">{calculatedData.consumablesCost.toFixed(2)} €</span>
                                    </div>
                                    <div className="pt-2 mt-2 border-t border-gray-700 flex justify-between items-center font-bold text-white">
                                        <span>Total Achats</span>
                                        <span>{(calculatedData.packagingCost + calculatedData.consumablesCost).toFixed(2)} €</span>
                                    </div>
                                </div>
                            </div>

                        </div>
                    ) : (
                         <div className="p-6 text-center text-gray-500 border border-gray-700 border-dashed rounded-xl">
                            Configurez le façonnage.
                        </div>
                    )}
                  </div>

                  <div className="mt-8 pt-8 border-t border-gray-800">
                     {calculatedData && (
                        <div className="flex justify-between items-center text-2xl font-bold text-white mb-2">
                            <span>Total Finitions</span>
                            <span>{calculatedData.totalCost?.toFixed(2)} €</span>
                        </div>
                    )}
                    <p className="text-xs text-gray-400 text-right mb-6">Ajouté au montant final</p>
                    
                    <button 
                         onClick={handleSave}
                         disabled={loading || !calculatedData}
                        className="w-full bg-brand-600 text-white py-4 rounded-xl font-bold hover:bg-brand-500 transition-all shadow-lg shadow-brand-900/50 hover:shadow-brand-600/30 disabled:opacity-50 disabled:cursor-not-allowed transform hover:-translate-y-0.5 active:translate-y-0"
                    >
                        {loading ? 'Calcul...' : 'Valider Étape'}
                    </button>
                    {(item.labor_data || item.packaging_data) && (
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
