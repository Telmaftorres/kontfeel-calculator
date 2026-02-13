import React, { useState } from 'react';
import axios from '../lib/axios';
import { useNavigate, Link } from 'react-router-dom';

export default function OptionCreate() {
    const navigate = useNavigate();
    const [formData, setFormData] = useState({
        name: '',
        type: 'select',
        values: '', // For select inputs
        default_value: '',
        is_required: false,
        order: ''
    });
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState(null);

    const handleChange = (e) => {
        const { name, value, type, checked } = e.target;
        setFormData(prev => ({
            ...prev,
            [name]: type === 'checkbox' ? checked : value
        }));
    };

    const handleSubmit = async (e) => {
        e.preventDefault();
        setLoading(true);
        setError(null);

        try {
            await axios.post('/product-options', formData);
            navigate('/options');
        } catch (err) {
            setError(err.response?.data?.message || "Une erreur est survenue.");
        } finally {
            setLoading(false);
        }
    };

    return (
        <div className="max-w-xl mx-auto p-6 space-y-6">
            <div className="flex items-center justify-between">
                <h1 className="text-2xl font-bold text-gray-900">➕ Nouvelle Option</h1>
                <Link to="/options" className="text-gray-600 hover:text-gray-900 font-medium">
                    ← Retour
                </Link>
            </div>

            <div className="bg-white rounded-xl shadow-sm border border-gray-100 p-8">
                {error && <div className="mb-6 bg-red-50 text-red-700 p-4 rounded-md">{error}</div>}

                <form onSubmit={handleSubmit} className="space-y-6">
                    <div>
                        <label className="block text-sm font-medium text-gray-700 mb-1">Nom (affiché dans le devis) <span className="text-red-500">*</span></label>
                        <input type="text" name="name" required value={formData.name} onChange={handleChange} className="block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm py-2 px-3 border" />
                    </div>

                    <div>
                        <label className="block text-sm font-medium text-gray-700 mb-1">Type de champ <span className="text-red-500">*</span></label>
                        <select name="type" value={formData.type} onChange={handleChange} className="block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm py-2 px-3 border">
                            <option value="select">Liste déroulante (Select)</option>
                            <option value="text">Texte libre</option>
                            <option value="checkbox">Case à cocher (Oui/Non)</option>
                            <option value="number">Nombre</option>
                        </select>
                    </div>

                    {formData.type === 'select' && (
                        <div>
                            <label className="block text-sm font-medium text-gray-700 mb-1">Valeurs possibles (séparées par virgule)</label>
                            <input type="text" name="values" value={formData.values} onChange={handleChange} placeholder="Ex: Brillant, Mat, Soft Touch" className="block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm py-2 px-3 border" />
                            <p className="mt-1 text-xs text-gray-500">Saisissez les options séparées par une virgule.</p>
                        </div>
                    )}

                    <div className="grid grid-cols-2 gap-4">
                        <div>
                             <label className="block text-sm font-medium text-gray-700 mb-1">Valeur par défaut</label>
                             <input type="text" name="default_value" value={formData.default_value} onChange={handleChange} className="block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm py-2 px-3 border" />
                        </div>
                         <div>
                             <label className="block text-sm font-medium text-gray-700 mb-1">Ordre d'affichage</label>
                             <input type="number" name="order" value={formData.order} onChange={handleChange} className="block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm py-2 px-3 border" />
                        </div>
                    </div>

                    <div className="pt-2">
                         <div className="flex items-start">
                            <div className="flex h-5 items-center">
                                <input id="is_required" name="is_required" type="checkbox" checked={formData.is_required} onChange={handleChange} className="h-4 w-4 text-brand-600 border-gray-300 rounded" />
                            </div>
                            <div className="ml-3 text-sm">
                                <label htmlFor="is_required" className="font-medium text-gray-700">Obligatoire</label>
                                <p className="text-gray-500">L'utilisateur devra obligatoirement remplir ce champ.</p>
                            </div>
                        </div>
                    </div>

                    <div className="pt-6 flex justify-end border-t border-gray-100">
                        <button type="submit" disabled={loading} className="bg-brand-600 text-white px-6 py-2 rounded-md font-medium hover:bg-brand-700 disabled:opacity-50 transition-colors shadow-sm">
                            {loading ? 'Création...' : '✅ Créer l\'Option'}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    );
}
