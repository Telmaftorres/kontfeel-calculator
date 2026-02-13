import React, { useState, useEffect } from 'react';
import axios from '../lib/axios';
import { Link } from 'react-router-dom';

export default function CategoryList() {
    const [categories, setCategories] = useState([]);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState(null);

    useEffect(() => {
        const fetchCategories = async () => {
            try {
                const response = await axios.get('/categories');
                const data = response.data.data || response.data;
                setCategories(Array.isArray(data) ? data : []);
            } catch (err) {
                console.error("Error fetching categories:", err);
                setError('Impossible de charger les catégories.');
            } finally {
                setLoading(false);
            }
        };
        fetchCategories();
    }, []);

    if (loading) return <div className="p-8 text-center">Chargement des catégories...</div>;

    return (
        <div className="p-4 space-y-6">
            <div className="flex justify-between items-center bg-white p-6 rounded-lg shadow-sm border border-gray-100">
                <div>
                   <h1 className="text-2xl font-bold text-gray-900">Catégories</h1>
                   <p className="text-gray-500 mt-1">Classification de vos produits</p>
                </div>
                <Link to="/categories/create" className="bg-brand-600 text-white px-4 py-2 rounded-md hover:bg-brand-700 transition-colors shadow-sm font-medium">
                    + Nouvelle Catégorie
                </Link>
            </div>

            {error && <div className="bg-red-50 text-red-700 p-4 rounded-md border border-red-200">{error}</div>}

            {categories.length === 0 ? (
                <div className="bg-white p-12 rounded-lg shadow-sm border border-gray-100 text-center">
                    <p className="text-gray-500 mb-4 text-lg">Aucune catégorie trouvée.</p>
                </div>
            ) : (
                <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
                    {categories.map((cat) => (
                        <div key={cat.id} className="bg-white p-6 rounded-lg shadow-sm border border-gray-100 hover:shadow-md transition-shadow">
                            <h3 className="text-lg font-bold text-gray-900">{cat.name}</h3>

                            
                            <div className="mt-4">
                                {(() => {
                                    // Filter out components (tech parts) to show only sellable products
                                    const visibleProducts = cat.product_templates?.filter(p => !p.is_component_only) || [];
                                    
                                    return (
                                        <>
                                            <h4 className="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-2">Produits ({visibleProducts.length})</h4>
                                            {visibleProducts.length > 0 ? (
                                                <ul className="space-y-1">
                                                    {visibleProducts.map(prod => (
                                                        <li key={prod.id} className="text-sm text-gray-700 bg-gray-50 px-2 py-1 rounded border border-gray-100 flex justify-between items-center">
                                                            <span>{prod.name}</span>
                                                            <Link to={`/products/${prod.id}/edit`} className="text-xs text-brand-600 hover:text-brand-800">Voir</Link>
                                                        </li>
                                                    ))}
                                                </ul>
                                            ) : (
                                                <p className="text-xs text-gray-400 italic">Aucun produit visible.</p>
                                            )}
                                        </>
                                    );
                                })()}
                            </div>

                            <div className="mt-4 pt-4 border-t border-gray-100 flex justify-end">
                                <Link to={`/categories/${cat.id}/edit`} className="text-blue-600 hover:text-blue-800 text-sm font-medium">Modifier Catégorie</Link>
                            </div>
                        </div>
                    ))}
                </div>
            )}
        </div>
    );
}
