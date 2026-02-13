import React, { useState, useEffect } from 'react';
import axios from '../lib/axios';
import { useNavigate, Link } from 'react-router-dom';

export default function ConsumableCreate() {
    const navigate = useNavigate();
    const [formData, setFormData] = useState({
        type: 'packaging', // default
        name: '',
        format: '',
        unit_price: '',
        weight_g: '',
        supplier_id: ''
    });
    const [suppliers, setSuppliers] = useState([]);
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState(null);

    useEffect(() => {
        axios.get('/suppliers').then(res => {
            setSuppliers(res.data.data || res.data);
        }).catch(err => console.error(err));
    }, []);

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
            await axios.post('/consumables', formData);
            navigate('/consumables');
        } catch (err) {
            setError(err.response?.data?.message || "Une erreur est survenue.");
        } finally {
            setLoading(false);
        }
    };

    return (
        <div className="max-w-xl mx-auto p-6 space-y-6">
            <div className="flex items-center justify-between">
                <h1 className="text-2xl font-bold text-gray-900">➕ Nouveau Consommable</h1>
                <Link to="/consumables" className="text-gray-600 hover:text-gray-900 font-medium">
                    ← Retour
                </Link>
            </div>

            <div className="bg-white rounded-xl shadow-sm border border-gray-100 p-8">
                {error && <div className="mb-6 bg-red-50 text-red-700 p-4 rounded-md">{error}</div>}

                <form onSubmit={handleSubmit} className="space-y-6">
                    <div>
                        <label className="block text-sm font-medium text-gray-700 mb-1">Type <span className="text-red-500">*</span></label>
                        <select name="type" value={formData.type} onChange={handleChange} className="block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm py-2 px-3 border">
                            <option value="packaging">Emballage (Carton, Tube...)</option>
                            <option value="consumable">Autre Consommable</option>
                        </select>
                    </div>

                    <div>
                        <label className="block text-sm font-medium text-gray-700 mb-1">Nom <span className="text-red-500">*</span></label>
                        <input type="text" name="name" required value={formData.name} onChange={handleChange} placeholder="ex: Caisse Américaine 60x40x40" className="block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm py-2 px-3 border" />
                    </div>

                    <div>
                        <label className="block text-sm font-medium text-gray-700 mb-1">Format (Optionnel)</label>
                        <input type="text" name="format" value={formData.format} onChange={handleChange} placeholder="ex: 600x400x400" className="block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm py-2 px-3 border" />
                    </div>

                    <div className="grid grid-cols-2 gap-4">
                        <div>
                            <label className="block text-sm font-medium text-gray-700 mb-1">Prix Unitaire (€)</label>
                            <input type="number" step="0.01" name="unit_price" value={formData.unit_price} onChange={handleChange} className="block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm py-2 px-3 border" />
                        </div>
                        <div>
                            <label className="block text-sm font-medium text-gray-700 mb-1">Poids (g)</label>
                            <input type="number" name="weight_g" value={formData.weight_g} onChange={handleChange} className="block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm py-2 px-3 border" />
                        </div>
                    </div>

                    <div>
                        <label className="block text-sm font-medium text-gray-700 mb-1">Fournisseur</label>
                        <select name="supplier_id" value={formData.supplier_id} onChange={handleChange} className="block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm py-2 px-3 border">
                            <option value="">-- Aucun --</option>
                            {suppliers.map(s => (
                                <option key={s.id} value={s.id}>{s.name}</option>
                            ))}
                        </select>
                    </div>

                    <div className="pt-6 flex justify-end border-t border-gray-100">
                        <button type="submit" disabled={loading} className="bg-brand-600 text-white px-6 py-2 rounded-md font-medium hover:bg-brand-700 disabled:opacity-50 transition-colors shadow-sm">
                            {loading ? 'Création...' : '✅ Créer'}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    );
}
