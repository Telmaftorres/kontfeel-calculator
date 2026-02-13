import React, { useState, useEffect } from 'react';
import axios from '../lib/axios';
import { useNavigate, useSearchParams, Link } from 'react-router-dom';

export default function TransportCreate() {
    const navigate = useNavigate();
    const [searchParams] = useSearchParams();
    const defaultMode = searchParams.get('mode') || 'affretement';

    const [formData, setFormData] = useState({
        mode: defaultMode,
        year: new Date().getFullYear(),
        department_code: '',
        pallet_count: '',
        min_kg: '',
        max_kg: '',
        price_ht: '',
        pricing_unit: 'FORFAIT'
    });
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState(null);

    const handleChange = (e) => {
        const { name, value } = e.target;
        setFormData(prev => ({
            ...prev,
            [name]: value
        }));
    };

    const handleSubmit = async (e) => {
        e.preventDefault();
        setLoading(true);
        setError(null);

        try {
            await axios.post('/transports', formData);
            navigate(`/transport?mode=${formData.mode}`);
        } catch (err) {
            setError(err.response?.data?.message || "Une erreur est survenue.");
        } finally {
            setLoading(false);
        }
    };

    return (
        <div className="max-w-xl mx-auto p-6 space-y-6">
            <div className="flex items-center justify-between">
                <h1 className="text-2xl font-bold text-gray-900">➕ Nouveau Tarif Transport</h1>
                <Link to="/transport" className="text-gray-600 hover:text-gray-900 font-medium">
                    ← Retour
                </Link>
            </div>

            <div className="bg-white rounded-xl shadow-sm border border-gray-100 p-8">
                {error && <div className="mb-6 bg-red-50 text-red-700 p-4 rounded-md">{error}</div>}

                <form onSubmit={handleSubmit} className="space-y-6">
                    <div className="grid grid-cols-2 gap-4">
                        <div>
                            <label className="block text-sm font-medium text-gray-700 mb-1">Mode</label>
                            <select name="mode" value={formData.mode} onChange={handleChange} className="block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm py-2 px-3 border">
                                <option value="affretement">Affrètement</option>
                                <option value="messagerie_plus">Messagerie +</option>
                                <option value="pack30">Pack 30</option>
                            </select>
                        </div>
                        <div>
                            <label className="block text-sm font-medium text-gray-700 mb-1">Année</label>
                            <input type="number" name="year" value={formData.year} onChange={handleChange} className="block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm py-2 px-3 border" />
                        </div>
                    </div>

                    <div>
                        <label className="block text-sm font-medium text-gray-700 mb-1">Département (ex: 75)</label>
                        <input type="text" name="department_code" maxLength="3" required value={formData.department_code} onChange={handleChange} className="block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm py-2 px-3 border" />
                    </div>

                    {formData.mode === 'affretement' && (
                        <div>
                            <label className="block text-sm font-medium text-gray-700 mb-1">Nombre de palettes (1-33)</label>
                            <input type="number" name="pallet_count" min="1" max="33" required value={formData.pallet_count} onChange={handleChange} className="block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm py-2 px-3 border" />
                        </div>
                    )}

                    {formData.mode === 'messagerie_plus' && (
                        <div className="grid grid-cols-2 gap-4">
                            <div>
                                <label className="block text-sm font-medium text-gray-700 mb-1">Poids Min (kg)</label>
                                <input type="number" step="0.01" name="min_kg" required value={formData.min_kg} onChange={handleChange} className="block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm py-2 px-3 border" />
                            </div>
                            <div>
                                <label className="block text-sm font-medium text-gray-700 mb-1">Poids Max (kg)</label>
                                <input type="number" step="0.01" name="max_kg" required value={formData.max_kg} onChange={handleChange} className="block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm py-2 px-3 border" />
                            </div>
                        </div>
                    )}

                    {formData.mode === 'pack30' && (
                        <div>
                            <label className="block text-sm font-medium text-gray-700 mb-1">Poids Max (kg)</label>
                            <input type="number" step="0.01" max="30" name="max_kg" required value={formData.max_kg} onChange={handleChange} className="block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm py-2 px-3 border" />
                        </div>
                    )}

                    <div className="grid grid-cols-2 gap-4">
                        <div>
                            <label className="block text-sm font-medium text-gray-700 mb-1">Prix HT (€)</label>
                            <input type="number" step="0.01" name="price_ht" required value={formData.price_ht} onChange={handleChange} className="block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm py-2 px-3 border" />
                        </div>
                        {formData.mode === 'messagerie_plus' && (
                            <div>
                                <label className="block text-sm font-medium text-gray-700 mb-1">Unité</label>
                                <select name="pricing_unit" value={formData.pricing_unit} onChange={handleChange} className="block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm py-2 px-3 border">
                                    <option value="FORFAIT">Forfait</option>
                                    <option value="PER_100KG">Par 100 kg</option>
                                </select>
                            </div>
                        )}
                    </div>

                    <div className="pt-6 flex justify-end border-t border-gray-100">
                        <button type="submit" disabled={loading} className="bg-brand-600 text-white px-6 py-2 rounded-md font-medium hover:bg-brand-700 disabled:opacity-50 transition-colors shadow-sm">
                            {loading ? 'Création...' : '✅ Créer le Tarif'}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    );
}
