import React, { useState, useEffect } from 'react';
import axios from '../lib/axios';
import { Link } from 'react-router-dom';

export default function PrintingList() {
    const [printingTypes, setPrintingTypes] = useState([]);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState(null);

    useEffect(() => {
        const fetchPrintingTypes = async () => {
            try {
                const response = await axios.get('/print-types');
                const data = response.data.data || response.data;
                setPrintingTypes(Array.isArray(data) ? data : []);
            } catch (err) {
                console.error("Error fetching printing types:", err);
                setError('Impossible de charger les types d\'impression.');
            } finally {
                setLoading(false);
            }
        };
        fetchPrintingTypes();
    }, []);

    const handleDelete = async (id) => {
        if (!window.confirm("Supprimer ce type d'impression ?")) return;
        try {
            await axios.delete(`/print-types/${id}`);
            setPrintingTypes(printingTypes.filter(p => p.id !== id));
        } catch (e) {
            console.error(e);
            alert("Erreur lors de la suppression.");
        }
    };

    if (loading) return <div className="p-8 text-center">Chargement...</div>;

    return (
        <div className="p-4 space-y-6">
            <div className="flex justify-between items-center bg-white p-6 rounded-lg shadow-sm border border-gray-100">
                <div>
                   <h1 className="text-2xl font-bold text-gray-900">Types d'Impression</h1>
                   <p className="text-gray-500 mt-1">Gérez les méthodes d'impression disponibles</p>
                </div>
                <Link to="/printing/create" className="bg-brand-600 text-white px-4 py-2 rounded-md hover:bg-brand-700 transition-colors shadow-sm font-medium">
                    + Nouveau Type
                </Link>
            </div>

            {error && <div className="bg-red-50 text-red-700 p-4 rounded-md border border-red-200">{error}</div>}

            {printingTypes.length === 0 ? (
                <div className="bg-white p-12 rounded-lg shadow-sm border border-gray-100 text-center">
                    <p className="text-gray-500 mb-4 text-lg">Aucun type d'impression trouvé.</p>
                </div>
            ) : (
                <div className="bg-white shadow-sm overflow-hidden sm:rounded-lg border border-gray-100">
                    <table className="min-w-full divide-y divide-gray-200">
                        <thead className="bg-gray-50">
                            <tr>
                                <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nom</th>
                                <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Prix / m²</th>
                                <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Infos</th>
                                <th className="relative px-6 py-3"><span className="sr-only">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody className="bg-white divide-y divide-gray-200">
                            {printingTypes.map((item) => (
                                <tr key={item.id} className="hover:bg-gray-50 transition-colors">
                                    <td className="px-6 py-4 whitespace-nowrap font-medium text-gray-900">{item.name}</td>
                                    <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{item.price_per_m2} €</td>
                                    <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <div className="flex space-x-2">
                                            {item.mode_prod && <span className="px-2 py-0.5 rounded text-xs font-medium bg-green-100 text-green-800">Prod</span>}
                                            {item.recto && <span className="px-2 py-0.5 rounded text-xs font-medium bg-blue-100 text-blue-800">Recto</span>}
                                            {item.verso && <span className="px-2 py-0.5 rounded text-xs font-medium bg-indigo-100 text-indigo-800">Verso</span>}
                                        </div>
                                    </td>
                                    <td className="px-6 py-4 whitespace-nowrap text-right text-sm font-medium space-x-3">
                                        <Link to={`/printing/${item.id}/edit`} className="text-blue-600 hover:text-blue-900">Modifier</Link>
                                        <button onClick={() => handleDelete(item.id)} className="text-red-600 hover:text-red-900">Supprimer</button>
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
