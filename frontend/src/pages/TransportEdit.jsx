import React, { useState, useEffect } from 'react';
import axios from '../lib/axios';
import { useNavigate, useParams, Link } from 'react-router-dom';

export default function TransportEdit() {
    const { id } = useParams();
    const navigate = useNavigate();
    const [formData, setFormData] = useState(null);
    const [loading, setLoading] = useState(true);
    const [saving, setSaving] = useState(false);
    const [error, setError] = useState(null);

    useEffect(() => {
        const fetchRate = async () => {
            try {
                const response = await axios.get(`/transports/${id}`);
                setFormData(response.data);
            } catch (err) {
                console.error(err);
                setError("Impossible de charger ce tarif.");
            } finally {
                setLoading(false);
            }
        };
        fetchRate();
    }, [id]);

    const handleChange = (e) => {
        const { name, value } = e.target;
        setFormData(prev => ({
            ...prev,
            [name]: value
        }));
    };

    const handleSubmit = async (e) => {
        e.preventDefault();
        setSaving(true);
        setError(null);

        try {
            await axios.put(`/transports/${id}`, formData);
            navigate(`/transport?mode=${formData.mode}`);
        } catch (err) {
            setError(err.response?.data?.message || "Une erreur est survenue.");
        } finally {
            setSaving(false);
        }
    };

    if (loading) return <div className="p-8 text-center bg-gray-50">Chargement...</div>;
    if (!formData) return <div className="p-8 text-center text-red-600">Tarif introuvable.</div>;

    return (
        <div className="max-w-xl mx-auto p-6 space-y-6">
            <div className="flex items-center justify-between">
                <h1 className="text-2xl font-bold text-gray-900">✏️ Modifier Tarif Transport</h1>
                <Link to="/transport" className="text-gray-600 hover:text-gray-900 font-medium">
                    ← Retour
                </Link>
            </div>

            <div className="bg-white rounded-xl shadow-sm border border-gray-100 p-8">
                {error && <div className="mb-6 bg-red-50 text-red-700 p-4 rounded-md">{error}</div>}

                <form onSubmit={handleSubmit} className="space-y-6">
                    <div className="bg-gray-50 p-4 rounded-md mb-6 text-sm text-gray-600">
                        <span className="font-semibold">Mode:</span> {formData.mode} | 
                        <span className="ml-2 font-semibold">Dép:</span> {formData.department_code} | 
                        <span className="ml-2 font-semibold">Année:</span> {formData.year}
                    </div>

                    {formData.mode === 'affretement' && (
                        <div>
                            <label className="block text-sm font-medium text-gray-700 mb-1">Nombre de palettes</label>
                            <input type="number" name="pallet_count" min="1" max="33" value={formData.pallet_count} onChange={handleChange} className="block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm py-2 px-3 border" />
                        </div>
                    )}

                    {formData.mode === 'messagerie_plus' && (
                        <div className="grid grid-cols-2 gap-4">
                            <div>
                                <label className="block text-sm font-medium text-gray-700 mb-1">Poids Min (kg)</label>
                                <input type="number" step="0.01" name="min_kg" value={formData.min_kg} onChange={handleChange} className="block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm py-2 px-3 border" />
                            </div>
                            <div>
                                <label className="block text-sm font-medium text-gray-700 mb-1">Poids Max (kg)</label>
                                <input type="number" step="0.01" name="max_kg" value={formData.max_kg} onChange={handleChange} className="block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm py-2 px-3 border" />
                            </div>
                        </div>
                    )}

                    {formData.mode === 'pack30' && (
                        <div>
                            <label className="block text-sm font-medium text-gray-700 mb-1">Poids Max (kg)</label>
                            <input type="number" step="0.01" name="max_kg" value={formData.max_kg} onChange={handleChange} className="block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm py-2 px-3 border" />
                        </div>
                    )}

                    <div className="grid grid-cols-2 gap-4">
                        <div>
                            <label className="block text-sm font-medium text-gray-700 mb-1">Prix HT (€)</label>
                            <input type="number" step="0.01" name="price_ht" value={formData.price_ht} onChange={handleChange} className="block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm py-2 px-3 border" />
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
                        <button type="submit" disabled={saving} className="bg-brand-600 text-white px-6 py-2 rounded-md font-medium hover:bg-brand-700 disabled:opacity-50 transition-colors shadow-sm">
                            {saving ? 'Enregistrement...' : '💾 Enregistrer'}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    );
}
