import React, { useState, useEffect } from 'react';
import axios from '../../lib/axios';
import toast from 'react-hot-toast';

export default function AddItemForm({ quoteId, onAdd, onCancel }) {
    const [products, setProducts] = useState([]);
    const [selectedProduct, setSelectedProduct] = useState('');
    const [quantity, setQuantity] = useState(1);
    const [dimensions, setDimensions] = useState({ largeur: 0, hauteur: 0, profondeur: 0 });
    const [loading, setLoading] = useState(false);

    useEffect(() => {
        const fetchProducts = async () => {
            try {
                const response = await axios.get('/product-templates', {
                    params: { selectable_only: 1 }
                });
                setProducts(response.data.data);
            } catch (err) {
                console.error('Failed to load products', err);
                toast.error("Erreur chargement produits");
            }
        };
        fetchProducts();
    }, []);

    const handleSubmit = async (e) => {
        e.preventDefault();
        setLoading(true);
        try {
            await axios.post(`/quotes/${quoteId}/items`, {
                product_template_id: selectedProduct,
                quantity: quantity,
                dimensions: dimensions,
                custom_dimensions: {}, 
                printing_requirements: {}
            });
            toast.success("Produit ajouté !");
            onAdd(); // Callback to parent to refresh
            
            // Reset
            setSelectedProduct('');
            setQuantity(1);
            setDimensions({ largeur: 0, hauteur: 0, profondeur: 0 });
        } catch (err) {
            console.error(err);
            toast.error('Erreur ajout: ' + (err.response?.data?.message || err.message));
        } finally {
            setLoading(false);
        }
    };

    return (
        <div className="bg-white rounded-2xl shadow-xl shadow-gray-200/50 border border-gray-100 p-8 mb-8 animate-fadeIn relative overflow-hidden">
             <div className="absolute top-0 right-0 p-4 opacity-5 pointer-events-none">
                <svg className="w-48 h-48" viewBox="0 0 24 24" fill="currentColor"><path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z"/></svg>
             </div>

            <div className="flex justify-between items-center mb-6 relative z-10">
                <h3 className="text-xl font-bold text-gray-900 flex items-center gap-2">
                    <span className="bg-blue-100 text-blue-600 p-2 rounded-lg text-lg">✨</span>
                    Ajouter un produit au devis
                </h3>
                <button 
                    onClick={onCancel} 
                    className="text-gray-400 hover:text-red-500 w-10 h-10 flex items-center justify-center rounded-full hover:bg-red-50 transition-colors"
                >
                    <svg className="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>
            
            <form onSubmit={handleSubmit} className="space-y-6 relative z-10">
                <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div className="col-span-1 md:col-span-2">
                        <label className="block text-sm font-bold text-gray-700 mb-2">Modèle de produit</label>
                        <select 
                            className="block w-full rounded-xl border-gray-200 shadow-sm focus:border-blue-500 focus:ring-blue-500 py-3 px-4 bg-gray-50 text-gray-900 text-lg"
                            value={selectedProduct}
                            onChange={(e) => setSelectedProduct(e.target.value)}
                            required
                        >
                            <option value="">-- Sélectionner un produit --</option>
                            {products.map(p => (
                                <option key={p.id} value={p.id}>{p.name} ({p.type})</option>
                            ))}
                        </select>
                    </div>
                </div>
                
                <div className="p-6 bg-gray-50 rounded-xl border border-gray-100 space-y-4">
                    <h4 className="text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">Configuration Initiale</h4>
                    
                    <div className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-6">
                        <div>
                            <label className="block text-sm font-medium text-gray-700 mb-1">Quantité</label>
                            <input 
                                type="number" 
                                min="1"
                                className="block w-full rounded-xl border-gray-200 shadow-sm focus:border-blue-500 focus:ring-blue-500 py-2.5 px-3 bg-white"
                                value={quantity}
                                onChange={(e) => setQuantity(e.target.value)}
                                required
                            />
                        </div>

                        <div>
                            <label className="block text-sm font-medium text-gray-700 mb-1">Largeur (mm)</label>
                            <input 
                                type="number" 
                                className="block w-full rounded-xl border-gray-200 shadow-sm focus:border-blue-500 focus:ring-blue-500 py-2.5 px-3 bg-white"
                                value={dimensions.largeur}
                                onChange={(e) => setDimensions({...dimensions, largeur: parseInt(e.target.value) || 0})}
                            />
                        </div>
                        <div>
                            <label className="block text-sm font-medium text-gray-700 mb-1">Hauteur (mm)</label>
                            <input 
                                type="number" 
                                className="block w-full rounded-xl border-gray-200 shadow-sm focus:border-blue-500 focus:ring-blue-500 py-2.5 px-3 bg-white"
                                value={dimensions.hauteur}
                                onChange={(e) => setDimensions({...dimensions, hauteur: parseInt(e.target.value) || 0})}
                            />
                        </div>
                        <div>
                            <label className="block text-sm font-medium text-gray-700 mb-1">Profondeur (mm)</label>
                            <input 
                                type="number" 
                                className="block w-full rounded-xl border-gray-200 shadow-sm focus:border-blue-500 focus:ring-blue-500 py-2.5 px-3 bg-white"
                                value={dimensions.profondeur}
                                onChange={(e) => setDimensions({...dimensions, profondeur: parseInt(e.target.value) || 0})}
                            />
                        </div>
                    </div>
                </div>

                <div className="flex justify-end pt-4 gap-3">
                    <button 
                        type="button"
                        onClick={onCancel}
                        className="px-6 py-3 rounded-xl border-2 border-transparent text-gray-500 font-bold hover:bg-gray-100 transition-colors"
                    >
                        Annuler
                    </button>
                    <button 
                        type="submit"
                        disabled={loading}
                        className="px-8 py-3 rounded-xl bg-brand-600 text-white font-bold hover:bg-brand-500 shadow-lg shadow-brand-900/20 transition-all transform hover:-translate-y-0.5 disabled:opacity-50 flex items-center gap-2"
                    >
                        {loading ? 'Création...' : (
                            <>
                                <span>Ajouter le produit</span>
                                <svg className="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M12 4v16m8-8H4" /></svg>
                            </>
                        )}
                    </button>
                </div>
            </form>
        </div>
    );
}
