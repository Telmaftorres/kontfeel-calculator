import React, { useState, useEffect } from 'react';
import axios from '../lib/axios';
import { Link } from 'react-router-dom';

export default function MaterialList() {
    const [materials, setMaterials] = useState([]);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState(null);

    useEffect(() => {
        const fetchMaterials = async () => {
            try {
                const response = await axios.get('/materials');
                const data = response.data.data || response.data;
                setMaterials(Array.isArray(data) ? data : []);
            } catch (err) {
                console.error("Error fetching materials:", err);
                setError('Impossible de charger les matières. Vérifiez que vous êtes connecté.');
            } finally {
                setLoading(false);
            }
        };
        fetchMaterials();
    }, []);

    if (loading) return <div className="p-8 text-center">Chargement des matières...</div>;

    return (
        <div className="p-4 space-y-6">
            <div className="flex justify-between items-center bg-white p-6 rounded-lg shadow-sm border border-gray-100">
                <div>
                   <h1 className="text-2xl font-bold text-gray-900">Matières</h1>
                   <p className="text-gray-500 mt-1">Gestion des supports (PVC, Dibond, etc.)</p>
                </div>
                <Link to="/materials/create" className="bg-brand-600 text-white px-4 py-2 rounded-md hover:bg-brand-700 transition-colors shadow-sm font-medium">
                    + Nouvelle Matière
                </Link>
            </div>

            {error && <div className="bg-red-50 text-red-700 p-4 rounded-md border border-red-200">{error}</div>}

            {materials.length === 0 ? (
                <div className="bg-white p-12 rounded-lg shadow-sm border border-gray-100 text-center">
                    <p className="text-gray-500 mb-4 text-lg">Aucune matière trouvée.</p>
                </div>
            ) : (
                <div className="bg-white shadow-sm overflow-hidden sm:rounded-lg border border-gray-100">
                    <table className="min-w-full divide-y divide-gray-200">
                        <thead className="bg-gray-50">
                            <tr>
                                <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nom</th>
                                <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Spécification</th>
                                <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Dim. Feuille</th>
                                <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Prix Feuille</th>
                                <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Fournisseurs</th>
                                <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Poids</th>
                                <th className="relative px-6 py-3"><span className="sr-only">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody className="bg-white divide-y divide-gray-200">
                            {materials.map((item) => (
                                <tr key={item.id} className="hover:bg-gray-50 transition-colors">
                                    <td className="px-6 py-4 whitespace-nowrap font-medium text-gray-900">{item.name}</td>
                                    <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{item.specification || '—'}</td>
                                    <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        {item.sheet_width && item.sheet_height ? `${item.sheet_width} × ${item.sheet_height} mm` : '—'}
                                    </td>
                                    <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        {item.sheet_price ? `${parseFloat(item.sheet_price).toFixed(2)} €` : '—'}
                                    </td>
                                    <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        {item.suppliers && item.suppliers.length > 0 
                                            ? item.suppliers.map(s => s.name).join(', ') 
                                            : '—'}
                                    </td>
                                    <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        {item.weight_g_m2 ? `${item.weight_g_m2} g/m²` : '—'}
                                    </td>
                                    <td className="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                        <Link to={`/materials/${item.id}/edit`} className="text-blue-600 hover:text-blue-900">Modifier</Link>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}
        </div>
    );
}
