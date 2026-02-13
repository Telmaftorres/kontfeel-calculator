import React, { useState, useEffect } from 'react';
import axios from '../lib/axios';
import { useNavigate, useParams, Link } from 'react-router-dom';

export default function PrintingEdit() {
    const { id } = useParams();
    const navigate = useNavigate();
    const [formData, setFormData] = useState({
        name: '',
        specification: '',
        price_per_m2: '',
        mode_prod: false,
        recto: true,
        verso: false,
        recto_verso_type: ''
    });
    const [loading, setLoading] = useState(true);
    const [saving, setSaving] = useState(false);
    const [error, setError] = useState(null);

    useEffect(() => {
        const fetchPrinting = async () => {
            try {
                const response = await axios.get(`/print-types/${id}`);
                const data = response.data.data || response.data;
                setFormData({
                    name: data.name || '',
                    specification: data.specification || '',
                    price_per_m2: data.price_per_m2 || '',
                    mode_prod: !!data.mode_prod,
                    recto: !!data.recto,
                    verso: !!data.verso,
                    recto_verso_type: data.recto_verso_type || ''
                });
            } catch (err) {
                console.error(err);
                setError("Impossible de charger le type d'impression.");
            } finally {
                setLoading(false);
            }
        };
        fetchPrinting();
    }, [id]);

    const handleChange = (e) => {
        const { name, value, type, checked } = e.target;
        setFormData(prev => ({
            ...prev,
            [name]: type === 'checkbox' ? checked : value
        }));
    };

    const handleSubmit = async (e) => {
        e.preventDefault();
        setSaving(true);
        setError(null);

        try {
            await axios.put(`/print-types/${id}`, formData);
            navigate('/printing');
        } catch (err) {
            setError(err.response?.data?.message || "Une erreur est survenue.");
        } finally {
            setSaving(false);
        }
    };

    if (loading) return <div className="p-8 text-center">Chargement...</div>;

    return (
        <div className="max-w-xl mx-auto p-6 space-y-6">
            <div className="flex items-center justify-between">
                <h1 className="text-2xl font-bold text-gray-900">✏️ Modifier Type d'Impression</h1>
                <Link to="/printing" className="text-gray-600 hover:text-gray-900 font-medium">
                    ← Retour
                </Link>
            </div>

            <div className="bg-white rounded-xl shadow-sm border border-gray-100 p-8">
                {error && <div className="mb-6 bg-red-50 text-red-700 p-4 rounded-md">{error}</div>}

                <form onSubmit={handleSubmit} className="space-y-6">
                    <div>
                        <label className="block text-sm font-medium text-gray-700 mb-1">Nom <span className="text-red-500">*</span></label>
                        <input type="text" name="name" required value={formData.name} onChange={handleChange} className="block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm py-2 px-3 border" />
                    </div>

                    <div>
                        <label className="block text-sm font-medium text-gray-700 mb-1">Spécification technique</label>
                        <textarea name="specification" value={formData.specification} onChange={handleChange} className="block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm py-2 px-3 border" rows="3"></textarea>
                    </div>

                    <div>
                        <label className="block text-sm font-medium text-gray-700 mb-1">Prix au m² (€)</label>
                        <input type="number" step="0.01" name="price_per_m2" value={formData.price_per_m2} onChange={handleChange} className="block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm py-2 px-3 border" />
                    </div>

                    <div className="space-y-4 pt-4 border-t border-gray-100">
                        <div className="flex items-center">
                             <input id="mode_prod" name="mode_prod" type="checkbox" checked={formData.mode_prod} onChange={handleChange} className="h-4 w-4 text-brand-600 border-gray-300 rounded" />
                             <label htmlFor="mode_prod" className="ml-2 text-sm font-medium text-gray-700">Mode Production</label>
                        </div>
                        
                        <div className="flex items-center">
                             <input id="recto" name="recto" type="checkbox" checked={formData.recto} onChange={handleChange} className="h-4 w-4 text-brand-600 border-gray-300 rounded" />
                             <label htmlFor="recto" className="ml-2 text-sm font-medium text-gray-700">Impression Recto</label>
                        </div>

                        <div className="flex items-center">
                             <input id="verso" name="verso" type="checkbox" checked={formData.verso} onChange={handleChange} className="h-4 w-4 text-brand-600 border-gray-300 rounded" />
                             <label htmlFor="verso" className="ml-2 text-sm font-medium text-gray-700">Impression Verso</label>
                        </div>
                    </div>

                    {formData.verso && (
                        <div>
                             <label className="block text-sm font-medium text-gray-700 mb-1">Type Recto/Verso</label>
                             <select name="recto_verso_type" value={formData.recto_verso_type} onChange={handleChange} className="block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm py-2 px-3 border">
                                <option value="">Choisir...</option>
                                <option value="identique">Identique</option>
                                <option value="different">Différent</option>
                             </select>
                        </div>
                    )}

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
