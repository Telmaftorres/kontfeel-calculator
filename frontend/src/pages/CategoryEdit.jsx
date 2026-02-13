import React, { useState, useEffect } from 'react';
import axios from '../lib/axios';
import { useNavigate, useParams, Link } from 'react-router-dom';

export default function CategoryEdit() {
    const { id } = useParams();
    const navigate = useNavigate();
    
    const [name, setName] = useState('');
    const [selectedProducts, setSelectedProducts] = useState([]);
    const [products, setProducts] = useState([]);
    
    const [loading, setLoading] = useState(true);
    const [saving, setSaving] = useState(false);
    const [error, setError] = useState(null);

    useEffect(() => {
        const fetchData = async () => {
            try {
                // Fetch category AND all products
                const [catRes, prodRes] = await Promise.all([
                    axios.get(`/categories/${id}`),
                    axios.get('/product-templates')
                ]);

                const category = catRes.data.data;
                const allProducts = prodRes.data.data || prodRes.data; // Handle pagination wrapper if present

                setName(category.name || '');
                setProducts(Array.isArray(allProducts) ? allProducts : []);
                
                // Pre-select products belonging to this category
                // We trust the API to return the relationship, or we derive it from allProducts
                const categoryProducts = category.product_templates?.map(p => p.id) || [];
                setSelectedProducts(categoryProducts);

            } catch (err) {
                console.error("Error fetching data:", err);
                setError("Impossible de charger les données.");
            } finally {
                setLoading(false);
            }
        };
        fetchData();
    }, [id]);


    const [searchTerm, setSearchTerm] = useState('');
    const [searchResults, setSearchResults] = useState([]);

    // Filter products when search term changes
    useEffect(() => {
        if (searchTerm.trim() === '') {
            setSearchResults([]);
            return;
        }
        
        const term = searchTerm.toLowerCase();
        const filtered = products.filter(p => 
            p.name.toLowerCase().includes(term) && 
            !selectedProducts.includes(p.id) // Don't show already selected
        );
        setSearchResults(filtered);
    }, [searchTerm, products, selectedProducts]);


    const addProduct = (productId) => {
        setSelectedProducts(prev => [...prev, productId]);
        setSearchTerm(''); // Clear search to reset
    };

    const removeProduct = (productId) => {
        setSelectedProducts(prev => prev.filter(id => id !== productId));
    };

    const handleSubmit = async (e) => {
        e.preventDefault();
        setSaving(true);
        setError(null);

        try {
            await axios.put(`/categories/${id}`, {
                name,
                product_ids: selectedProducts
            });
            navigate('/categories');
        } catch (err) {
            setError(err.response?.data?.message || "Une erreur est survenue lors de la modification.");
        } finally {
            setSaving(false);
        }
    };

    if (loading) return <div className="p-8 text-center">Chargement...</div>;

    return (
        <div className="max-w-2xl mx-auto p-6 space-y-6">
            <div className="flex items-center justify-between">
                <h1 className="text-2xl font-bold text-gray-900">✏️ Modifier la Catégorie</h1>
                <Link to="/categories" className="text-gray-600 hover:text-gray-900 font-medium">
                    ← Retour
                </Link>
            </div>

            <div className="bg-white rounded-xl shadow-sm border border-gray-100 p-8">
                {error && (
                   <div className="mb-6 bg-red-50 text-red-700 p-4 rounded-md border border-red-200">
                       {error}
                   </div>
                )}

                <form onSubmit={handleSubmit} className="space-y-6">
                    <div>
                        <label className="block text-sm font-medium text-gray-700 mb-1">
                            Nom de la catégorie <span className="text-red-500">*</span>
                        </label>
                        <input
                            type="text"
                            required
                            value={name}
                            onChange={(e) => setName(e.target.value)}
                            className="block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm py-2 px-3 border"
                        />
                    </div>

                    <div>
                        <label className="block text-sm font-medium text-gray-700 mb-2">
                           Produits associés ({selectedProducts.length})
                        </label>
                        
                        {/* Selected Products List */}
                        {selectedProducts.length > 0 && (
                            <div className="mb-4 flex flex-wrap gap-2">
                                {selectedProducts.map(id => {
                                    const prod = products.find(p => p.id === id);
                                    if (!prod) return null;
                                    return (
                                        <span key={id} className="inline-flex items-center px-2.5 py-0.5 rounded-full text-sm font-medium bg-blue-100 text-blue-800">
                                            {prod.name}
                                            <button
                                                type="button"
                                                onClick={() => removeProduct(id)}
                                                className="ml-1.5 inline-flex flex-shrink-0 h-4 w-4 rounded-full text-blue-600 hover:bg-blue-200 hover:text-blue-900 focus:outline-none focus:bg-blue-500 focus:text-white"
                                            >
                                                <span className="sr-only">Retirer</span>
                                                <svg className="h-2 w-2" stroke="currentColor" fill="none" viewBox="0 0 8 8">
                                                    <path strokeLinecap="round" strokeWidth="1.5" d="M1 1l6 6m0-6L1 7" />
                                                </svg>
                                            </button>
                                        </span>
                                    );
                                })}
                            </div>
                        )}

                        {/* Search Input */}
                        <div className="relative">
                            <div className="pointer-events-none absolute inset-y-0 left-0 pl-3 flex items-center">
                                <svg className="h-5 w-5 text-gray-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                    <path fillRule="evenodd" d="M8 4a4 4 0 100 8 4 4 0 000-8zM2 8a6 6 0 1110.89 3.476l4.817 4.817a1 1 0 01-1.414 1.414l-4.816-4.816A6 6 0 012 8z" clipRule="evenodd" />
                                </svg>
                            </div>
                            <input
                                type="text"
                                className="block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm pl-10 py-2 border"
                                placeholder="Rechercher un produit à ajouter..."
                                value={searchTerm}
                                onChange={(e) => setSearchTerm(e.target.value)}
                            />
                            
                            {/* Suggestions Dropdown */}
                            {searchTerm && (
                                <div className="absolute z-10 mt-1 w-full bg-white shadow-lg max-h-60 rounded-md py-1 text-base ring-1 ring-black ring-opacity-5 overflow-auto sm:text-sm">
                                    {searchResults.length > 0 ? (
                                        searchResults.map(product => (
                                            <div
                                                key={product.id}
                                                className="cursor-pointer select-none relative py-2 pl-3 pr-9 hover:bg-gray-100"
                                                onClick={() => addProduct(product.id)}
                                            >
                                                <span className="font-medium block truncate">
                                                    {product.name}
                                                </span>
                                                {product.category && (
                                                    <span className="text-gray-400 text-xs block truncate">
                                                        Actuellement: {product.category.name}
                                                    </span>
                                                )}
                                            </div>
                                        ))
                                    ) : (
                                        <div className="cursor-default select-none relative py-2 pl-3 pr-9 text-gray-500 italic">
                                            Aucun produit trouvé
                                        </div>
                                    )}
                                </div>
                            )}
                        </div>
                    </div>

                    <div className="pt-4 flex justify-end border-t border-gray-100">
                        <button
                            type="submit"
                            disabled={saving}
                            className="bg-brand-600 text-white px-6 py-2 rounded-md font-medium hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-brand-500 disabled:opacity-50 transition-colors shadow-sm"
                        >
                            {saving ? 'Enregistrement...' : '💾 Enregistrer les modifications'}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    );
}
