import React, { useState, useEffect } from 'react';
import axios from '../lib/axios';
import { useNavigate, useParams, Link } from 'react-router-dom';

export default function SupplierEdit() {
    const { id } = useParams();
    const navigate = useNavigate();
    const [formData, setFormData] = useState({
        name: ''
    });
    const [loading, setLoading] = useState(true);
    const [saving, setSaving] = useState(false);
    const [error, setError] = useState(null);

    useEffect(() => {
        const fetchSupplier = async () => {
            try {
                const response = await axios.get(`/suppliers/${id}`);
                const data = response.data.data || response.data;
                setFormData({
                    name: data.name || ''
                });
            } catch (err) {
                console.error("Error fetching supplier:", err);
                setError("Impossible de charger le fournisseur.");
            } finally {
                setLoading(false);
            }
        };
        fetchSupplier();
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
            await axios.put(`/suppliers/${id}`, formData);
            navigate('/suppliers');
        } catch (err) {
            setError(err.response?.data?.message || "Une erreur est survenue lors de la modification.");
        } finally {
            setSaving(false);
        }
    };

    if (loading) return <div className="p-8 text-center">Chargement...</div>;

    return (
        <div className="max-w-xl mx-auto p-6 space-y-6">
            <div className="flex items-center justify-between">
                <h1 className="text-2xl font-bold text-gray-900">✏️ Modifier le Fournisseur</h1>
                <Link to="/suppliers" className="text-gray-600 hover:text-gray-900 font-medium">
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
                            Nom du fournisseur <span className="text-red-500">*</span>
                        </label>
                        <input
                            type="text"
                            name="name"
                            required
                            value={formData.name}
                            onChange={handleChange}
                            className="block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm py-2 px-3 border"
                        />
                    </div>

                    <div className="pt-6 flex justify-end border-t border-gray-100">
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
