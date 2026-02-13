import React, { useState, useEffect } from 'react';
import { useNavigate } from 'react-router-dom';
import CalculatorService from '../services/calculatorService';

export default function QuoteCreate() {
    const navigate = useNavigate();
    const [categories, setCategories] = useState([]);
    const [selectedCategory, setSelectedCategory] = useState(null);
    const [products, setProducts] = useState([]);
    const [selectedProduct, setSelectedProduct] = useState(null);
    const [quantity, setQuantity] = useState(1);
    const [dimensions, setDimensions] = useState({ largeur: 0, hauteur: 0, profondeur: 0 });
    const [items, setItems] = useState([]); // This will hold the quote items
    const [quoteId, setQuoteId] = useState(null);
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState(null);

    // Initial load: Get Categories
    useEffect(() => {
        const init = async () => {
            try {
                // Fetch categories
                const catRes = await CalculatorService.getCategories();
                setCategories(catRes.data.data);
            } catch (err) {
                console.error("Init error:", err);
                setError("Impossible d'initialiser les catégories.");
            }
        };
        init();
    }, []);

    const handleCategoryChange = async (categoryId) => {
        setSelectedCategory(categoryId);
        setSelectedProduct(null);
        setProducts([]);
        if (!categoryId) return;

        try {
            const res = await CalculatorService.getProducts(categoryId);
            setProducts(res.data.data);
        } catch (err) {
            console.error("Error fetching products:", err);
            setError("Erreur chargement produits.");
        }
    };

    const handleAddItem = async () => {
        if (!selectedProduct) return alert("Sélectionnez un produit");
        if (quantity < 1) return alert("Quantité invalide");

        setLoading(true);
        try {
            let currentQuoteId = quoteId;
            
            // Create quote if it doesn't exist yet
            if (!currentQuoteId) {
                const quoteRes = await CalculatorService.createQuote();
                currentQuoteId = quoteRes.data.quote.id;
                setQuoteId(currentQuoteId);
            }

            // Clean dimensions: remove 0 or null values to pass validation (min:1)
            const cleanedDimensions = {};
            if (dimensions.largeur > 0) cleanedDimensions.largeur = dimensions.largeur;
            if (dimensions.hauteur > 0) cleanedDimensions.hauteur = dimensions.hauteur;
            if (dimensions.profondeur > 0) cleanedDimensions.profondeur = dimensions.profondeur;

            const payload = {
                product_template_id: selectedProduct.id,
                quantity: parseInt(quantity),
                dimensions: cleanedDimensions,
                custom_dimensions: [], 
            };

            await CalculatorService.addItem(currentQuoteId, payload);
            
            // Refresh quote items
            const quoteRes = await CalculatorService.getQuote(currentQuoteId);
            console.log("Updated items from API:", quoteRes.data.quote.items);
            setItems(quoteRes.data.quote.items);
            
            // Reset selection
            setSelectedProduct(null);
            setQuantity(1);
            setDimensions({ largeur: 0, hauteur: 0, profondeur: 0 });
        } catch (err) {
            console.error("Error adding item:", err);
            setError("Erreur lors de l'ajout au devis.");
        } finally {
            setLoading(false);
        }
    };

    const handleRemoveItem = async (itemId) => {
        if(!confirm("Supprimer cet élément ?")) return;
        try {
            await CalculatorService.removeItem(quoteId, itemId);
            setItems(prev => prev.filter(i => i.id !== itemId));
        } catch(err) {
            console.error(err);
            alert("Erreur suppression");
        }
    };

    const handleContinue = () => {
        navigate(`/quotes/${quoteId}`); 
    };

    // Calculate total items excluding technical components
    // Added console logs for debugging
    const totalItems = items.reduce((acc, item) => {
        console.log(`Item ${item.id}: label=${item.template?.name}, qty=${item.quantity} (${typeof item.quantity}), is_tech=${item.is_technical_component} (${typeof item.is_technical_component})`);
        if (item.is_technical_component) return acc;
        return acc + (Number(item.quantity) || 0);
    }, 0);
    
    console.log("RENDER: totalItems =", totalItems);

    return (
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
            {/* Header */}
            <div className="flex flex-col md:flex-row md:items-center justify-between mb-10 gap-4">
                <div>
                    <h1 className="text-4xl font-extrabold text-gray-900 tracking-tight">Nouveau Devis</h1>
                    <p className="mt-2 text-lg text-gray-500">Ajoutez des produits au panier pour commencer le chiffrage.</p>
                </div>
                <div className="flex items-center gap-4">
                     {quoteId && <span className="px-4 py-2 bg-blue-50 text-blue-700 rounded-full font-mono font-medium text-sm border border-blue-100">Devis #{quoteId}</span>}
                    <button onClick={() => navigate('/quotes')} className="bg-white border border-gray-300 text-gray-700 px-5 py-2.5 rounded-lg font-medium hover:bg-gray-50 transition shadow-sm">
                        Annuler
                    </button>
                    {items.length > 0 && (
                        <button onClick={handleContinue} className="bg-brand-600 text-white px-5 py-2.5 rounded-lg font-bold hover:bg-brand-700 transition shadow-lg shadow-brand-200">
                            Continuer &rarr;
                        </button>
                    )}
                </div>
            </div>

            {error && <div className="bg-red-50 text-red-700 p-4 rounded-lg mb-8 border border-red-200 shadow-sm">{error}</div>}

            <div className="grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
                
                {/* LEFT: Selection Card */}
                <div className="lg:col-span-7 space-y-8">
                    <div className="bg-white rounded-2xl shadow-xl shadow-gray-200/50 border border-gray-100 overflow-hidden">
                        <div className="p-8 border-b border-gray-50 bg-gradient-to-r from-gray-50 to-white">
                            <h2 className="text-xl font-bold text-gray-800 flex items-center gap-2">
                                <span className="flex items-center justify-center w-8 h-8 rounded-full bg-brand-100 text-brand-600 text-sm">1</span>
                                Sélection Produits
                            </h2>
                        </div>
                        
                        <div className="p-8 space-y-8">
                            {/* Category Selection */}
                            <div className="space-y-4">
                                <label className="block text-sm font-bold text-gray-700 uppercase tracking-wide">
                                    Catégorie
                                </label>
                                <div className="relative">
                                    <select 
                                        className="block w-full rounded-xl border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 text-lg py-3 px-4 appearance-none"
                                        value={selectedCategory || ''}
                                        onChange={(e) => handleCategoryChange(e.target.value)}
                                    >
                                        <option value="">-- Choisir une catégorie --</option>
                                        {categories.map(cat => (
                                            <option key={cat.id} value={cat.id}>{cat.name}</option>
                                        ))}
                                    </select>
                                    <div className="pointer-events-none absolute inset-y-0 right-0 flex items-center px-4 text-gray-500">
                                        <svg className="h-5 w-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                            <path fillRule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clipRule="evenodd" />
                                        </svg>
                                    </div>
                                </div>
                            </div>

                            {/* Product Selection */}
                            <div className={`transition-all duration-500 ${selectedCategory ? 'opacity-100' : 'opacity-50 blur-sm pointer-events-none'}`}>
                                <label className="block text-sm font-bold text-gray-700 uppercase tracking-wide mb-3">
                                    Produit
                                </label>
                                <select 
                                    className="block w-full rounded-xl border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 text-lg py-3 px-4"
                                    value={selectedProduct ? selectedProduct.id : ''}
                                    onChange={(e) => setSelectedProduct(products.find(p => p.id == e.target.value))}
                                    disabled={!selectedCategory}
                                >
                                    <option value="">-- Choisir un produit dans la liste --</option>
                                    {products.map(p => (
                                        <option key={p.id} value={p.id}>{p.name}</option>
                                    ))}
                                </select>
                            </div>

                            {/* Dimensions */}
                            <div className={`transition-all duration-500 ${selectedProduct ? 'opacity-100' : 'opacity-50 blur-sm pointer-events-none'}`}>
                                {selectedProduct?.dimension_schema !== 'NONE' && (
                                    <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                        {(selectedProduct?.dimension_schema === 'WH' || selectedProduct?.dimension_schema === 'HWD') && (
                                            <div>
                                                <label className="block text-sm font-bold text-gray-700 uppercase tracking-wide mb-2">Largeur (mm)</label>
                                                <input 
                                                    type="number" 
                                                    className="block w-full rounded-xl border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 text-lg py-3 px-4 font-mono font-medium"
                                                    value={dimensions.largeur}
                                                    onChange={(e) => setDimensions({...dimensions, largeur: parseInt(e.target.value) || 0})}
                                                    disabled={!selectedProduct}
                                                />
                                            </div>
                                        )}
                                        { (selectedProduct?.dimension_schema === 'WH' || selectedProduct?.dimension_schema === 'HWD') && (
                                            <div>
                                                <label className="block text-sm font-bold text-gray-700 uppercase tracking-wide mb-2">Hauteur (mm)</label>
                                                <input 
                                                    type="number" 
                                                    className="block w-full rounded-xl border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 text-lg py-3 px-4 font-mono font-medium"
                                                    value={dimensions.hauteur}
                                                    onChange={(e) => setDimensions({...dimensions, hauteur: parseInt(e.target.value) || 0})}
                                                    disabled={!selectedProduct}
                                                />
                                            </div>
                                        )}
                                        {selectedProduct?.dimension_schema === 'HWD' && (
                                            <div>
                                                <label className="block text-sm font-bold text-gray-700 uppercase tracking-wide mb-2">Profondeur (mm)</label>
                                                <input 
                                                    type="number" 
                                                    className="block w-full rounded-xl border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 text-lg py-3 px-4 font-mono font-medium"
                                                    value={dimensions.profondeur}
                                                    onChange={(e) => setDimensions({...dimensions, profondeur: parseInt(e.target.value) || 0})}
                                                    disabled={!selectedProduct}
                                                />
                                            </div>
                                        )}
                                    </div>
                                )}
                            </div>

                            {/* Quantity & Add */}
                            <div className={`flex flex-col sm:flex-row gap-4 items-stretch transition-all duration-500 ${selectedProduct ? 'opacity-100' : 'opacity-50 blur-sm pointer-events-none'}`}>
                                <div className="w-full sm:w-1/3">
                                    <label className="block text-sm font-bold text-gray-700 uppercase tracking-wide mb-2">
                                        Quantité
                                    </label>
                                    <input 
                                        type="number" 
                                        min="1"
                                        className="block w-full rounded-xl border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 text-lg py-3 px-4 font-mono font-medium"
                                        value={quantity}
                                        onChange={(e) => setQuantity(e.target.value)}
                                        disabled={!selectedProduct}
                                    />
                                </div>
                                <div className="w-full sm:w-2/3 flex items-end">
                                    <button 
                                        onClick={handleAddItem}
                                        disabled={!selectedProduct || loading}
                                        className="w-full bg-brand-600 text-white rounded-xl font-bold text-lg py-3 hover:bg-brand-700 transition-all shadow-lg hover:shadow-xl transform hover:-translate-y-0.5 disabled:opacity-50 disabled:cursor-not-allowed disabled:transform-none"
                                    >
                                        {loading ? 'Ajout en cours...' : 'Ajouter au panier'}
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {/* RIGHT: Summary Card */}
                <div className="lg:col-span-5 relative">
                    <div className="sticky top-8 space-y-6">
                        <div className="bg-gray-900 text-white rounded-2xl shadow-2xl overflow-hidden ring-1 ring-white/10">
                            <div className="p-6 border-b border-gray-800 flex justify-between items-center bg-gray-800/50">
                                <h2 className="text-lg font-bold flex items-center gap-2">
                                    <span className="flex items-center justify-center w-6 h-6 rounded-full bg-gray-700 text-gray-300 text-xs shadow-inner">2</span>
                                    Récapitulatif
                                </h2>
                                <span className="bg-gray-800 px-3 py-1 rounded-full text-xs font-medium text-gray-400">
                                    {String(totalItems)} articles
                                </span>
                            </div>

                            {/* List area */}
                            <div className="p-6 min-h-[300px] flex flex-col">
                                {items.length === 0 ? (
                                    <div className="flex-1 flex flex-col items-center justify-center text-gray-500 space-y-4">
                                        <svg className="w-16 h-16 opacity-20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="1.5" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                                        </svg>
                                        <p className="text-sm">Votre devis est vide pour le moment.</p>
                                    </div>
                                ) : (
                                    <div className="space-y-3 flex-1">
                                        {items.map((item, idx) => (
                                            <div key={item.id} className="group bg-gray-800/50 hover:bg-gray-800 p-4 rounded-xl border border-gray-700 flex justify-between items-center transition-all">
                                                <div>
                                                    <div className="font-semibold text-white">{item.template?.name || 'Produit'}</div>
                                                    <div className="text-sm text-gray-400 mt-1 flex items-center gap-2">
                                                        <span className="bg-gray-700 px-2 py-0.5 rounded text-xs text-white">x{item.quantity}</span>
                                                        {item.is_technical_component && <span className="text-[10px] bg-gray-700 text-gray-400 px-1 rounded border border-gray-600">Technique</span>}
                                                    </div>
                                                </div>
                                                <button 
                                                    onClick={() => handleRemoveItem(item.id)}
                                                    className="w-8 h-8 flex items-center justify-center rounded-full text-gray-500 hover:bg-red-500/10 hover:text-red-400 transition-colors opacity-0 group-hover:opacity-100"
                                                    title="Retirer"
                                                >
                                                    <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M6 18L18 6M6 6l12 12" />
                                                    </svg>
                                                </button>
                                            </div>
                                        ))}
                                    </div>
                                )}
                            </div>
                            
                            {/* Footer Actions */}
                            {items.length > 0 && (
                                <div className="p-6 bg-gray-800/50 border-t border-gray-800">
                                    <button 
                                        onClick={handleContinue}
                                        className="w-full bg-brand-600 text-white rounded-xl font-bold py-4 hover:bg-brand-500 transition-all shadow-lg hover:shadow-brand-500/30 flex items-center justify-center gap-2 group-hover:gap-4"
                                    >
                                        Configurer les produits <span className="transition-transform group-hover:translate-x-1">&rarr;</span>
                                    </button>
                                </div>
                            )}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    );
}
