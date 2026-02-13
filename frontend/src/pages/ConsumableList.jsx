import React, { useState, useEffect } from 'react';
import axios from '../lib/axios';
import { Link } from 'react-router-dom';

export default function ConsumableList() {
    const [consumables, setConsumables] = useState([]);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState(null);

    useEffect(() => {
        const fetchConsumables = async () => {
            try {
                const response = await axios.get('/consumables');
                const data = response.data.data || response.data;
                setConsumables(Array.isArray(data) ? data : []);
            } catch (err) {
                console.error("Error fetching consumables:", err);
                setError('Impossible de charger les consommables.');
            } finally {
                setLoading(false);
            }
        };
        fetchConsumables();
    }, []);

    const handleDelete = async (id) => {
        if (!window.confirm("Supprimer ce consommable ?")) return;
        try {
            await axios.delete(`/consumables/${id}`);
            setConsumables(consumables.filter(c => c.id !== id));
        } catch (e) {
            console.error(e);
            alert("Erreur lors de la suppression.");
        }
    };

    if (loading) return <div className="p-8 text-center">Chargement des consommables...</div>;

    const packagingItems = consumables.filter(c => c.type === 'packaging');
    const otherItems = consumables.filter(c => c.type !== 'packaging');

    return (
        <div className="p-4 space-y-8">
            <div className="flex justify-between items-center bg-white p-6 rounded-lg shadow-sm border border-gray-100">
                <div>
                   <h1 className="text-2xl font-bold text-gray-900">Consommables & Emballages</h1>
                   <p className="text-gray-500 mt-1">Gestion des cartons, adhésifs et autres fournitures</p>
                </div>
                <Link to="/consumables/create" className="bg-brand-600 text-white px-4 py-2 rounded-md hover:bg-brand-700 transition-colors shadow-sm font-medium">
                    + Nouveau
                </Link>
            </div>

            {error && <div className="bg-red-50 text-red-700 p-4 rounded-md border border-red-200">{error}</div>}

            {/* Packaging Section */}
            <div>
                <h2 className="text-lg font-semibold text-gray-900 mb-4 flex items-center">
                    📦 Emballages (Cartons, Tubes...)
                    <span className="ml-2 bg-blue-100 text-blue-800 text-xs font-semibold px-2.5 py-0.5 rounded-full">{packagingItems.length}</span>
                </h2>
                {packagingItems.length > 0 ? (
                    <div className="bg-white shadow-sm overflow-hidden sm:rounded-lg border border-gray-100 mb-8">
                        <table className="min-w-full divide-y divide-gray-200">
                            <thead className="bg-gray-50">
                                <tr>
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nom</th>
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Format</th>
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Prix U.</th>
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Poids</th>
                                    <th className="relative px-6 py-3"><span className="sr-only">Actions</span></th>
                                </tr>
                            </thead>
                            <tbody className="bg-white divide-y divide-gray-200">
                                {packagingItems.map((item) => (
                                    <tr key={item.id} className="hover:bg-gray-50 transition-colors">
                                        <td className="px-6 py-4 whitespace-nowrap font-medium text-gray-900">{item.name}</td>
                                        <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{item.format || '-'}</td>
                                        <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{item.unit_price} €</td>
                                        <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{item.weight_g ? `${item.weight_g} g` : '-'}</td>
                                        <td className="px-6 py-4 whitespace-nowrap text-right text-sm font-medium space-x-3">
                                            <Link to={`/consumables/${item.id}/edit`} className="text-blue-600 hover:text-blue-900">Modifier</Link>
                                            <button onClick={() => handleDelete(item.id)} className="text-red-600 hover:text-red-900">Supprimer</button>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                ) : <p className="text-gray-500 italic mb-8 ml-4">Aucun emballage.</p>}
            </div>

            {/* Other Consumables Section */}
            <div>
                <h2 className="text-lg font-semibold text-gray-900 mb-4 flex items-center">
                    🛠️ Autres Consommables
                    <span className="ml-2 bg-gray-100 text-gray-800 text-xs font-semibold px-2.5 py-0.5 rounded-full">{otherItems.length}</span>
                </h2>
                {otherItems.length > 0 ? (
                    <div className="bg-white shadow-sm overflow-hidden sm:rounded-lg border border-gray-100">
                        <table className="min-w-full divide-y divide-gray-200">
                            <thead className="bg-gray-50">
                                <tr>
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nom</th>
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Format</th>
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Prix U.</th>
                                    <th className="relative px-6 py-3"><span className="sr-only">Actions</span></th>
                                </tr>
                            </thead>
                            <tbody className="bg-white divide-y divide-gray-200">
                                {otherItems.map((item) => (
                                    <tr key={item.id} className="hover:bg-gray-50 transition-colors">
                                        <td className="px-6 py-4 whitespace-nowrap font-medium text-gray-900">{item.name}</td>
                                        <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{item.format || '-'}</td>
                                        <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{item.unit_price} €</td>
                                        <td className="px-6 py-4 whitespace-nowrap text-right text-sm font-medium space-x-3">
                                            <Link to={`/consumables/${item.id}/edit`} className="text-blue-600 hover:text-blue-900">Modifier</Link>
                                            <button onClick={() => handleDelete(item.id)} className="text-red-600 hover:text-red-900">Supprimer</button>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                ) : <p className="text-gray-500 italic ml-4">Aucun autre consommable.</p>}
            </div>
        </div>
    );
}
