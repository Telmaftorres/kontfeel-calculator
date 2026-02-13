import React, { useState, useEffect } from 'react';
import axios from '../lib/axios';
import { Link } from 'react-router-dom';

export default function ProductList() {
    const [products, setProducts] = useState([]);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState(null);
    const [searchTerm, setSearchTerm] = useState('');
    const [filterType, setFilterType] = useState('all'); // all, simple, composed, component

    useEffect(() => {
        const fetchProducts = async () => {
            try {
                // Fetch from the newly exposed API endpoint
                const response = await axios.get('/product-templates');
                // Handle different pagination structures and ensure array
                const data = response.data.data || response.data;
                setProducts(Array.isArray(data) ? data : []);
            } catch (err) {
                console.error("Error fetching products:", err);
                setError('Impossible de charger les produits. Vérifiez que vous êtes connecté.');
            } finally {
                setLoading(false);
            }
        };

        fetchProducts();
    }, []);

    const filteredProducts = products.filter(product => {
        const term = searchTerm.toLowerCase();
        const name = (product.product_name || product.name || '').toLowerCase();
        const category = (product.category?.name || '').toLowerCase();
        const matchesSearch = name.includes(term) || category.includes(term);

        let matchesType = true;
        if (filterType === 'simple') {
            matchesType = product.type === 'simple' && !product.is_component_only;
        } else if (filterType === 'composed') {
            matchesType = product.type === 'composed';
        } else if (filterType === 'component') {
            matchesType = product.is_component_only;
        }

        return matchesSearch && matchesType;
    });

    if (loading) return (
        <div className="flex justify-center items-center h-64">
            <div className="animate-spin rounded-full h-12 w-12 border-b-2 border-brand-600"></div>
        </div>
    );

    return (
        <div className="space-y-6">
            <div className="sm:flex sm:items-center sm:justify-between">
                <div>
                   <h1 className="text-3xl font-bold text-gray-900 tracking-tight">Produits</h1>
                   <p className="mt-2 text-sm text-gray-500">
                        Votre catalogue complet de {products.length} références.
                   </p>
                </div>
                <div className="mt-4 sm:mt-0 sm:flex-none">
                    <Link
                        to="/products/create"
                        className="inline-flex items-center justify-center rounded-md border border-transparent bg-brand-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2 sm:w-auto transition-transform active:scale-95"
                    >
                        + Nouveau Produit
                    </Link>
                </div>
            </div>

            {/* Search Bar */}
            <div className="relative max-w-lg">
                <div className="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                    <svg className="h-5 w-5 text-gray-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fillRule="evenodd" d="M9 3.5a5.5 5.5 0 100 11 5.5 5.5 0 000-11zM2 9a7 7 0 1112.452 4.391l3.328 3.329a.75.75 0 11-1.06 1.06l-3.329-3.328A7 7 0 012 9z" clipRule="evenodd" />
                    </svg>
                </div>
                <input
                    type="text"
                    className="block w-full rounded-md border-gray-300 pl-10 focus:border-brand-500 focus:ring-brand-500 sm:text-sm py-3 shadow-sm border"
                    placeholder="Rechercher par nom ou catégorie..."
                    value={searchTerm}
                    onChange={(e) => setSearchTerm(e.target.value)}
                />
            </div>

            {/* Filters */}
            <div className="flex gap-2 border-b border-gray-200 pb-4">
                <button
                    onClick={() => setFilterType('all')}
                    className={`px-4 py-2 rounded-lg text-sm font-medium transition-colors ${
                        filterType === 'all' 
                        ? 'bg-gray-900 text-white' 
                        : 'bg-white text-gray-600 hover:bg-gray-50 border border-gray-200'
                    }`}
                >
                    Tous
                </button>
                <button
                    onClick={() => setFilterType('simple')}
                    className={`px-4 py-2 rounded-lg text-sm font-medium transition-colors ${
                        filterType === 'simple' 
                        ? 'bg-blue-600 text-white shadow-sm' 
                        : 'bg-white text-gray-600 hover:bg-gray-50 border border-gray-200'
                    }`}
                >
                    🔹 Produits Simples
                </button>
                <button
                    onClick={() => setFilterType('composed')}
                    className={`px-4 py-2 rounded-lg text-sm font-medium transition-colors ${
                        filterType === 'composed' 
                        ? 'bg-purple-600 text-white shadow-sm' 
                        : 'bg-white text-gray-600 hover:bg-gray-50 border border-gray-200'
                    }`}
                >
                    📦 Kits (Composés)
                </button>
                <button
                    onClick={() => setFilterType('component')}
                    className={`px-4 py-2 rounded-lg text-sm font-medium transition-colors ${
                        filterType === 'component' 
                        ? 'bg-gray-600 text-white shadow-sm' 
                        : 'bg-white text-gray-600 hover:bg-gray-50 border border-gray-200'
                    }`}
                >
                    ⚙️ Composants
                </button>
            </div>

            {error && (
                <div className="bg-red-50 text-red-700 p-4 rounded-md border border-red-200 flex items-center">
                    <svg className="h-5 w-5 mr-2" fill="currentColor" viewBox="0 0 20 20"><path fillRule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clipRule="evenodd"/></svg>
                    {error}
                </div>
            )}

            {filteredProducts.length === 0 ? (
                <div className="text-center py-20 bg-white rounded-xl shadow-sm border border-gray-100 border-dashed">
                    <svg className="mx-auto h-12 w-12 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
                    </svg>
                    <h3 className="mt-2 text-sm font-medium text-gray-900">Aucun produit trouvé</h3>
                    <p className="mt-1 text-sm text-gray-500">Essayez de modifier votre recherche ou créez un nouveau produit.</p>
                </div>
            ) : (
                <div className="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                    {filteredProducts.map((product) => (
                        <div key={product.id} className="group relative bg-white rounded-xl shadow-sm border border-gray-100 hover:shadow-lg transition-all duration-300 hover:-translate-y-1 overflow-hidden">
                            <div className="aspect-w-16 aspect-h-9 bg-gray-100 flex items-center justify-center h-48 overflow-hidden group-hover:opacity-90 transition-opacity">
                                {/* Placeholder for product image */}

                                {product.image_url ? (
                                    <img className="h-full w-full object-cover" src={product.image_url} alt={product.product_name || product.name || 'Product Image'} />
                                ) : (
                                    <div className="text-4xl text-gray-400">📦</div>
                                )}
                            </div>
                            <div className="p-5">
                                <div className="flex justify-between items-start">
                                    <div>
                                        <p className="text-xs font-semibold text-brand-600 uppercase tracking-wide">
                                            {product.category?.name || 'Non classé'}
                                        </p>
                                        <h3 className="mt-1 text-lg font-bold text-gray-900">
                                            {product.product_name || product.name || 'Sans nom'}
                                        </h3>
                                    </div>
                                    <span className="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                                        #{product.id}
                                    </span>
                                </div>
                                <div className="mt-4 flex flex-wrap gap-2">
                                     {product.type === 'composed' ? (
                                        <span className="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-purple-100 text-purple-800">
                                            📦 Kit Composé
                                        </span>
                                     ) : (
                                         <span className="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-blue-100 text-blue-800">
                                            🔹 Produit Simple
                                        </span>
                                     )}
                                     {product.is_component_only && (
                                         <span className="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-800">
                                            ⚙️ Composant
                                        </span>
                                     )}
                                </div>
                                <div className="mt-6">
                                    <Link 
                                        to={`/products/${product.id}`}
                                        className="w-full block text-center bg-white border border-gray-300 text-gray-700 py-2 px-4 rounded-lg text-sm font-medium hover:bg-gray-50 hover:text-gray-900 hover:border-gray-400 transition-colors"
                                    >
                                        Voir
                                    </Link>
                                </div>
                            </div>
                        </div>
                    ))}
                </div>
            )}
        </div>
    );
}
