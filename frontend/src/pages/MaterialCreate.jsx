import React, { useState, useEffect } from 'react';
import axios from '../lib/axios';
import { useNavigate, Link } from 'react-router-dom';

export default function MaterialCreate() {
    const navigate = useNavigate();
    const [formData, setFormData] = useState({
        name: '',
        specification: '',
        sheet_width: '',
        sheet_height: '',
        sheet_price: '',
        double_printing: false,
        weight_g_m2: '',
        suppliers: [] // Array of supplier IDs
    });
    const [suppliersList, setSuppliersList] = useState([]);
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState(null);

    useEffect(() => {
        const fetchSuppliers = async () => {
            try {
                const response = await axios.get('/suppliers');
                setSuppliersList(response.data.data || response.data);
            } catch (err) {
                console.error("Error loading suppliers:", err);
            }
        };
        fetchSuppliers();
    }, []);

    const handleChange = (e) => {
        const { name, value, type, checked } = e.target;
        setFormData(prev => ({
            ...prev,
            [name]: type === 'checkbox' ? checked : value
        }));
    };

    const handleSupplierChange = (e) => {
        const supplierId = parseInt(e.target.value);
        const isChecked = e.target.checked;
        
        setFormData(prev => {
            if (isChecked) {
                return { ...prev, suppliers: [...prev.suppliers, supplierId] };
            } else {
                return { ...prev, suppliers: prev.suppliers.filter(id => id !== supplierId) };
            }
        });
    };

    const handleSubmit = async (e) => {
        e.preventDefault();
        setLoading(true);
        setError(null);

        try {
            await axios.post('/materials', formData);
            navigate('/materials');
        } catch (err) {
            setError(err.response?.data?.message || "Une erreur est survenue lors de la création.");
        } finally {
            setLoading(false);
        }
    };

    return (
        <div className="max-w-3xl mx-auto p-6 space-y-6">
            <div className="flex items-center justify-between">
                <h1 className="text-2xl font-bold text-gray-900">➕ Nouvelle Matière</h1>
                <Link to="/materials" className="text-gray-600 hover:text-gray-900 font-medium">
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
                    <div className="grid grid-cols-1 gap-6 sm:grid-cols-2">
                        <div className="col-span-2 sm:col-span-1">
                            <label className="block text-sm font-medium text-gray-700 mb-1">
                                Nom <span className="text-red-500">*</span>
                            </label>
                            <input
                                type="text"
                                name="name"
                                required
                                value={formData.name}
                                onChange={handleChange}
                                placeholder="Ex: PVC blanc 3mm"
                                className="block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm py-2 px-3 border"
                            />
                        </div>

                        <div className="col-span-2 sm:col-span-1">
                            <label className="block text-sm font-medium text-gray-700 mb-1">
                                Spécification
                            </label>
                            <input
                                type="text"
                                name="specification"
                                value={formData.specification}
                                onChange={handleChange}
                                placeholder="Détails complémentaires..."
                                className="block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm py-2 px-3 border"
                            />
                        </div>
                    </div>

                    <div className="border-t border-gray-100 pt-6">
                        <h3 className="text-lg font-medium text-gray-900 mb-4 flex items-center">
                            📐 Dimensions de la feuille
                        </h3>
                        <div className="grid grid-cols-1 gap-6 sm:grid-cols-3">
                            <div>
                                <label className="block text-sm font-medium text-gray-700 mb-1">Largeur (mm)</label>
                                <input
                                    type="number"
                                    name="sheet_width"
                                    value={formData.sheet_width}
                                    onChange={handleChange}
                                    placeholder="2440"
                                    className="block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm py-2 px-3 border"
                                />
                            </div>
                            <div>
                                <label className="block text-sm font-medium text-gray-700 mb-1">Hauteur (mm)</label>
                                <input
                                    type="number"
                                    name="sheet_height"
                                    value={formData.sheet_height}
                                    onChange={handleChange}
                                    placeholder="1220"
                                    className="block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm py-2 px-3 border"
                                />
                            </div>
                            <div>
                                <label className="block text-sm font-medium text-gray-700 mb-1">Prix feuille (€)</label>
                                <input
                                    type="number"
                                    step="0.01"
                                    name="sheet_price"
                                    value={formData.sheet_price}
                                    onChange={handleChange}
                                    placeholder="42.50"
                                    className="block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm py-2 px-3 border"
                                />
                            </div>
                        </div>
                    </div>

                    <div className="border-t border-gray-100 pt-6">
                         <div className="flex items-start">
                            <div className="flex h-5 items-center">
                                <input
                                    id="double_printing"
                                    name="double_printing"
                                    type="checkbox"
                                    checked={formData.double_printing}
                                    onChange={handleChange}
                                    className="h-4 w-4 text-brand-600 focus:ring-brand-500 border-gray-300 rounded"
                                />
                            </div>
                            <div className="ml-3 text-sm">
                                <label htmlFor="double_printing" className="font-medium text-gray-700">Double impression</label>
                                <p className="text-gray-500">Cochez si vous pouvez imprimer 2 plaques à la fois.</p>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label className="block text-sm font-medium text-gray-700 mb-1">Poids (g/m²)</label>
                        <input
                            type="number"
                            name="weight_g_m2"
                            value={formData.weight_g_m2}
                            onChange={handleChange}
                            placeholder="Ex: 870"
                            className="block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm py-2 px-3 border"
                        />
                         <p className="mt-1 text-sm text-gray-500">Utilisé pour le calcul du transport.</p>
                    </div>

                    <div className="border-t border-gray-100 pt-6">
                        <label className="block text-sm font-medium text-gray-700 mb-2">Fournisseurs</label>
                        <div className="grid grid-cols-2 md:grid-cols-3 gap-2 bg-gray-50 p-4 rounded-lg border border-gray-200 max-h-48 overflow-y-auto">
                            {suppliersList.map(supplier => (
                                <div key={supplier.id} className="flex items-center space-x-2">
                                    <input 
                                        type="checkbox" 
                                        value={supplier.id}
                                        checked={formData.suppliers.includes(supplier.id)}
                                        onChange={handleSupplierChange}
                                        className="h-4 w-4 text-brand-600 focus:ring-brand-500 border-gray-300 rounded"
                                    />
                                    <span className="text-sm text-gray-700">{supplier.name}</span>
                                </div>
                            ))}
                            {suppliersList.length === 0 && <p className="text-xs text-gray-500 italic">Aucun fournisseur disponible.</p>}
                        </div>
                    </div>

                    <div className="pt-6 flex justify-end border-t border-gray-100">
                        <button
                            type="submit"
                            disabled={loading}
                            className="bg-brand-600 text-white px-6 py-2 rounded-md font-medium hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-brand-500 disabled:opacity-50 transition-colors shadow-sm"
                        >
                            {loading ? 'Création...' : '✅ Créer la Matière'}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    );
}
