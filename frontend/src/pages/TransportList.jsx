import React, { useState, useEffect } from 'react';
import axios from '../lib/axios';
import { Link, useSearchParams } from 'react-router-dom';

export default function TransportList() {
    const [searchParams, setSearchParams] = useSearchParams();
    const mode = searchParams.get('mode') || 'affretement';
    const year = searchParams.get('year') || new Date().getFullYear().toString();

    const [rates, setRates] = useState([]);
    const [loading, setLoading] = useState(true);
    const [page, setPage] = useState(1);
    const [lastPage, setLastPage] = useState(1);

    const modes = [
        { id: 'affretement', label: 'Affrètement' },
        { id: 'messagerie_plus', label: 'Messagerie +' },
        { id: 'pack30', label: 'Pack 30' },
    ];

    useEffect(() => {
        fetchRates();
    }, [mode, year, page]);

    const fetchRates = async () => {
        setLoading(true);
        try {
            const response = await axios.get('/transports', {
                params: { mode, year, page }
            });
            setRates(response.data.data);
            setLastPage(response.data.last_page);
        } catch (error) {
            console.error(error);
        } finally {
            setLoading(false);
        }
    };

    const handleDelete = async (id) => {
        if (!window.confirm("Supprimer ce tarif ?")) return;
        try {
            await axios.delete(`/transports/${id}`);
            fetchRates();
        } catch (e) {
            alert("Erreur lors de la suppression.");
        }
    };

    return (
        <div className="p-4 space-y-6">
            <div className="flex justify-between items-center bg-white p-6 rounded-lg shadow-sm border border-gray-100">
                <div>
                    <h1 className="text-2xl font-bold text-gray-900">Grilles Transport</h1>
                    <p className="text-gray-500 mt-1">Gestion des tarifs de livraison par département</p>
                </div>
                <Link to={`/transport/create?mode=${mode}`} className="bg-brand-600 text-white px-4 py-2 rounded-md hover:bg-brand-700 transition-colors shadow-sm font-medium">
                    + Nouveau Tarif
                </Link>
            </div>

            {/* Filters */}
            <div className="bg-white p-4 rounded-lg shadow-sm border border-gray-100 flex items-center space-x-4">
                <div className="flex space-x-1 bg-gray-100 p-1 rounded-md">
                    {modes.map(m => (
                        <button
                            key={m.id}
                            onClick={() => {
                                setSearchParams({ mode: m.id, year });
                                setPage(1);
                            }}
                            className={`px-4 py-2 text-sm font-medium rounded-md transition-all ${
                                mode === m.id ? 'bg-white text-gray-900 shadow-sm' : 'text-gray-500 hover:text-gray-700'
                            }`}
                        >
                            {m.label}
                        </button>
                    ))}
                </div>

                <div className="flex items-center space-x-2">
                    <label className="text-sm font-medium text-gray-700">Année :</label>
                    <select 
                        value={year} 
                        onChange={(e) => setSearchParams({ mode, year: e.target.value })}
                        className="border-gray-300 rounded-md text-sm focus:ring-brand-500 focus:border-brand-500"
                    >
                        {[2023, 2024, 2025, 2026, 2027].map(y => (
                            <option key={y} value={y}>{y}</option>
                        ))}
                    </select>
                </div>
            </div>

            {/* Rates Table */}
            <div className="bg-white shadow-sm overflow-hidden sm:rounded-lg border border-gray-100">
                {loading ? (
                    <div className="p-8 text-center text-gray-500">Chargement...</div>
                ) : rates.length === 0 ? (
                    <div className="p-12 text-center text-gray-500">Aucun tarif trouvé pour ces critères.</div>
                ) : (
                    <table className="min-w-full divide-y divide-gray-200">
                        <thead className="bg-gray-50">
                            <tr>
                                <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Dép.</th>
                                {mode === 'affretement' && <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Palettes</th>}
                                {mode === 'messagerie_plus' && <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Poids (Kg)</th>}
                                {mode === 'pack30' && <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Poids Max</th>}
                                <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Prix HT</th>
                                <th className="relative px-6 py-3"><span className="sr-only">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody className="bg-white divide-y divide-gray-200">
                            {rates.map((rate) => (
                                <tr key={rate.id} className="hover:bg-gray-50">
                                    <td className="px-6 py-4 whitespace-nowrap font-medium text-gray-900">
                                        <span className="inline-flex items-center justify-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                                            {rate.department_code}
                                        </span>
                                    </td>
                                    
                                    {mode === 'affretement' && (
                                        <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            {rate.pallet_count} pal.
                                        </td>
                                    )}

                                    {mode === 'messagerie_plus' && (
                                        <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            {Number(rate.min_kg)} - {Number(rate.max_kg)} kg
                                        </td>
                                    )}

                                    {mode === 'pack30' && (
                                        <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            Jusqu'à {Number(rate.max_kg)} kg
                                        </td>
                                    )}

                                    <td className="px-6 py-4 whitespace-nowrap font-medium text-gray-900">
                                        {Number(rate.price_ht).toFixed(2)} € 
                                        {rate.pricing_unit === 'PER_100KG' && <span className="text-xs text-gray-500 ml-1">/ 100kg</span>}
                                    </td>

                                    <td className="px-6 py-4 whitespace-nowrap text-right text-sm font-medium space-x-3">
                                        <Link to={`/transport/${rate.id}/edit`} className="text-blue-600 hover:text-blue-900">Modifier</Link>
                                        <button onClick={() => handleDelete(rate.id)} className="text-red-600 hover:text-red-900">Supprimer</button>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                )}

                {/* Pagination */}
                <div className="bg-white px-4 py-3 border-t border-gray-200 flex items-center justify-between sm:px-6">
                    <div className="flex-1 flex justify-between sm:hidden">
                        <button disabled={page === 1} onClick={() => setPage(p => p - 1)} className="relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 disabled:opacity-50">Précédent</button>
                        <button disabled={page === lastPage} onClick={() => setPage(p => p + 1)} className="ml-3 relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 disabled:opacity-50">Suivant</button>
                    </div>
                    <div className="hidden sm:flex-1 sm:flex sm:items-center sm:justify-between">
                        <div>
                            <p className="text-sm text-gray-700">
                                Page <span className="font-medium">{page}</span> sur <span className="font-medium">{lastPage}</span>
                            </p>
                        </div>
                        <div>
                            <nav className="relative z-0 inline-flex rounded-md shadow-sm -space-x-px" aria-label="Pagination">
                                <button disabled={page === 1} onClick={() => setPage(p => p - 1)} className="relative inline-flex items-center px-2 py-2 rounded-l-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50 disabled:opacity-50">Précédent</button>
                                <button disabled={page === lastPage} onClick={() => setPage(p => p + 1)} className="relative inline-flex items-center px-2 py-2 rounded-r-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50 disabled:opacity-50">Suivant</button>
                            </nav>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    );
}
