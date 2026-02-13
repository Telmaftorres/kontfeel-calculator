import React, { useState, useEffect } from 'react';
import { useParams, Link, useNavigate } from 'react-router-dom';
import axios from '../lib/axios';
import { ArrowLeftIcon, PencilIcon } from '@heroicons/react/24/outline';

export default function ProductShow() {
    const { id } = useParams();
    const navigate = useNavigate();
    const [product, setProduct] = useState(null);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState(null);
    const [uploading, setUploading] = useState(false);

    const fetchProduct = async () => {
        try {
            const response = await axios.get(`/product-templates/${id}`);
            setProduct(response.data.data);
        } catch (err) {
            console.error("Error fetching product:", err);
            setError("Impossible de charger le produit.");
        } finally {
            setLoading(false);
        }
    };

    useEffect(() => {
        fetchProduct();
    }, [id]);

    const handleImageUpload = async (e) => {
        const file = e.target.files[0];
        if (!file) return;

        setUploading(true);
        const formData = new FormData();
        formData.append('image', file);
        formData.append('_method', 'PUT'); // Method spoofing specifically for Laravel file upload on PUT

        try {
            // We need to send other required fields or use a specific endpoint... 
            // Actually, the update method might require validation rules to be met.
            // Let's try sending just the image. If validations fail on other fields, we might need a dedicated endpoint or send current values.
            // Given the controller validation 'nullable', other fields might be required if missing.
            // Let's construct a payload with current values to be safe, or hopefully the controller handles partial updates (usually not with PUT/bunch of required rules).
            
            // Wait, standard Laravel update usually validates all rules if they are 'required'.
            // Let's check the request. The controller uses ProductTemplateRequest or inline validation?
            // Inline: $validated = $request->validate([... 'name' => 'required', ...]);
            // This is problematic for a partial update.
            // Workaround: We will use the existing "Update" logic but we need to populate generic fields.
            // Actually, cleaner UI: The user asked for "upload image in product sheet". 
            // I'll make it work by re-fetching data? No, that's too complex for this view.
            // Best bet: Create a specific API endpoint for image upload OR just payload stuffing.
            // Let's try payload stuffing with current product data.
            
            formData.append('name', product.name);
            formData.append('type', product.type);
            formData.append('category_id', product.category_id);
            if (product.material_id) formData.append('material_id', product.material_id);
            formData.append('base_price', product.base_price);
            formData.append('dimension_schema', product.dimension_schema || 'NONE');

            await axios.post(`/product-templates/${id}`, formData, {
                headers: { 'Content-Type': 'multipart/form-data' }
            });
            
            // Refresh
            await fetchProduct();
            
        } catch (err) {
            console.error("Upload failed", err);
            alert("Erreur lors de l'upload de l'image.");
        } finally {
            setUploading(false);
        }
    };

    if (loading) return (
        <div className="flex justify-center items-center h-64">
            <div className="animate-spin rounded-full h-12 w-12 border-b-2 border-brand-600"></div>
        </div>
    );

    if (error) return (
        <div className="max-w-3xl mx-auto mt-8 p-4 bg-red-50 text-red-700 rounded-lg border border-red-200">
            {error}
            <button onClick={() => navigate('/products')} className="block mt-2 font-bold underline">Retour à la liste</button>
        </div>
    );

    if (!product) return null;

    return (
        <div className="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            {/* Header */}
            <div className="mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <div className="flex items-center gap-2 mb-1">
                        <Link to="/products" className="text-gray-500 hover:text-gray-700">
                            <ArrowLeftIcon className="h-5 w-5" />
                        </Link>
                        <span className="text-sm font-medium text-gray-500 uppercase tracking-wide">
                            {product.category?.name || 'Non classé'}
                        </span>
                    </div>
                    <h1 className="text-3xl font-bold text-gray-900">{product.name}</h1>
                </div>
                <Link
                    to={`/products/${id}/edit`}
                    className="inline-flex items-center justify-center px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-brand-500"
                >
                    <PencilIcon className="h-4 w-4 mr-2" />
                    Modifier la fiche
                </Link>
            </div>

            <div className="grid grid-cols-1 lg:grid-cols-12 gap-8">
                {/* Left Column: Image & Quick Stats (4 cols) */}
                <div className="lg:col-span-4 space-y-6">
                    {/* Image Card */}
                    <div className="bg-white shadow rounded-lg overflow-hidden border border-gray-100 group relative">
                        <div className="aspect-w-4 aspect-h-3 bg-gray-100 flex items-center justify-center relative">
                             {product.image_url ? (
                                <img src={product.image_url} alt={product.name} className="object-cover w-full h-full" />
                            ) : (
                                <div className="text-6xl">📦</div>
                            )}
                            
                            {/* Overlay for upload */}
                            <div className="absolute inset-0 bg-black bg-opacity-0 group-hover:bg-opacity-10 transition-all flex items-center justify-center opacity-0 group-hover:opacity-100">
                                <label className="cursor-pointer bg-white px-3 py-2 rounded-md shadow-sm text-sm font-medium text-gray-700 hover:text-brand-600 block">
                                    {uploading ? 'Chargement...' : 'Changer la photo'}
                                    <input type="file" className="hidden" accept="image/*" onChange={handleImageUpload} disabled={uploading} />
                                </label>
                            </div>
                        </div>
                        
                        <div className="p-4 bg-gray-50 border-t border-gray-100 flex justify-between items-center">
                            <span className="text-xs text-gray-500 font-medium uppercase">Gestion Image</span>
                            <label className="text-xs text-brand-600 font-bold cursor-pointer hover:underline">
                                {uploading ? '...' : (product.image_url ? 'Modifier' : 'Ajouter')}
                                <input type="file" className="hidden" accept="image/*" onChange={handleImageUpload} disabled={uploading} />
                            </label>
                        </div>
                    </div>

                    {/* Key Attributes Card */}
                    <div className="bg-white shadow rounded-lg border border-gray-100 p-5">
                         <h3 className="text-sm font-semibold text-gray-500 uppercase tracking-wide mb-4">Infos Clés</h3>
                         <dl className="space-y-4">
                            <div className="flex justify-between">
                                <dt className="text-sm text-gray-500">Type</dt>
                                <dd className="text-sm font-medium text-gray-900">
                                    {product.type === 'composed' ? '📦 Kit' : '🔹 Simple'} 
                                    {product.is_component_only && ' (Composant)'}
                                </dd>
                            </div>
                            <div className="flex justify-between">
                                <dt className="text-sm text-gray-500">ID Système</dt>
                                <dd className="text-sm font-mono text-gray-400">#{product.id}</dd>
                            </div>
                         </dl>
                    </div>
                </div>

                {/* Right Column: Detailed Specs (8 cols) */}
                <div className="lg:col-span-8 space-y-8">
                    
                    {/* Technical Specifications */}
                    <div className="bg-white shadow rounded-lg border border-gray-100 overflow-hidden">
                        <div className="px-6 py-4 border-b border-gray-100">
                            <h2 className="text-lg font-medium text-gray-900">Caractéristiques Techniques</h2>
                        </div>
                        <div className="px-6 py-6">
                            <dl className="grid grid-cols-1 sm:grid-cols-2 gap-x-12 gap-y-6">
                                {product.material && (
                                    <div className="sm:col-span-2">
                                        <dt className="text-sm font-medium text-gray-500">Matière</dt>
                                        <dd className="mt-1 text-sm text-gray-900 font-semibold">{product.material.name}</dd>
                                        <dd className="text-xs text-gray-500">
                                            Feuille : {product.material.sheet_width}x{product.material.sheet_height}mm • Prix chiffrage : {product.material.sheet_price}€
                                        </dd>
                                    </div>
                                )}

                                <div>
                                    <dt className="text-sm font-medium text-gray-500">Schéma Dimensionnel</dt>
                                    <dd className="mt-1 text-sm text-gray-900">
                                        {product.dimension_schema === 'WH' && 'Largeur x Hauteur'}
                                        {product.dimension_schema === 'HWD' && 'Hauteur x Largeur x Profondeur'}
                                        {product.dimension_schema === 'NONE' && 'Aucun (Fixe)'}
                                    </dd>
                                </div>

                                <div>
                                    <dt className="text-sm font-medium text-gray-500">Entrée Client</dt>
                                    <dd className="mt-1 text-sm text-gray-900">
                                        {product.requires_custom_dimensions ? 
                                            <span className="text-green-600">✅ Dimensions personnalisables</span> : 
                                            <span className="text-gray-500">🚫 Dimensions fixes</span>
                                        }
                                    </dd>
                                </div>

                                <div>
                                    <dt className="text-sm font-medium text-gray-500">Dimensions par défaut</dt>
                                    <dd className="mt-1 text-sm text-gray-900 font-mono bg-gray-50 inline-block px-2 py-1 rounded">
                                        {product.default_dimensions 
                                            ? `${product.default_dimensions.largeur || 0} x ${product.default_dimensions.hauteur || 0} ${product.default_dimensions.profondeur ? 'x ' + product.default_dimensions.profondeur : ''} mm`
                                            : '-'
                                        }
                                    </dd>
                                </div>

                                <div>
                                    <dt className="text-sm font-medium text-gray-500">Impression</dt>
                                    <dd className="mt-1 text-sm text-gray-900">
                                        {product.requires_printing ? '🖨️ Oui' : 'Non'}
                                    </dd>
                                </div>
                            </dl>
                        </div>
                    </div>

                    {/* Production / Cutting Rules */}
                    <div className="bg-white shadow rounded-lg border border-gray-100 overflow-hidden">
                        <div className="px-6 py-4 border-b border-gray-100 bg-gray-50">
                            <h2 className="text-lg font-medium text-gray-900">Règles de Fabrication (Découpe)</h2>
                        </div>
                         <div className="px-6 py-6 font-mono text-sm">
                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-6">
                                <div>
                                    <span className="block text-gray-500 text-xs uppercase">Temps de calage</span>
                                    <span className="font-bold text-gray-800">{product.cut_setup_minutes_per_sheet || 0} min</span> / feuille
                                </div>
                                <div>
                                    <span className="block text-gray-500 text-xs uppercase">Temps de découpe</span>
                                    <span className="font-bold text-gray-800">{product.cut_time_per_sheet_seconds || 0} sec</span> / feuille
                                </div>
                                {product.cut_time_note && (
                                    <div className="sm:col-span-2 mt-2 pt-2 border-t border-gray-200">
                                        <span className="block text-gray-500 text-xs uppercase mb-1">Algorithme / Note</span>
                                        <p className="text-gray-600 italic">{product.cut_time_note}</p>
                                    </div>
                                )}
                            </div>
                        </div>
                    </div>

                    {/* Description (only if exists) */}
                    {product.description && (
                         <div className="bg-white shadow rounded-lg border border-gray-100 overflow-hidden">
                            <div className="px-6 py-4 border-b border-gray-100">
                                <h2 className="text-lg font-medium text-gray-900">Description publique</h2>
                            </div>
                            <div className="px-6 py-6 prose text-gray-500 text-sm">
                                {product.description}
                            </div>
                        </div>
                    )}

                    {/* Kit Components */}
                    {product.type === 'composed' && product.components && product.components.length > 0 && (
                        <div className="bg-white shadow rounded-lg border border-gray-100 overflow-hidden">
                             <div className="px-6 py-4 border-b border-gray-100 flex justify-between items-center">
                                <h2 className="text-lg font-medium text-gray-900">Composition du Kit</h2>
                                <span className="bg-purple-100 text-purple-800 text-xs px-2 py-1 rounded-full">{product.components.length} éléments</span>
                            </div>
                            <table className="min-w-full divide-y divide-gray-200">
                                <thead className="bg-gray-50">
                                    <tr>
                                        <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Composant</th>
                                        <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Quantité</th>
                                        <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Mode Dimensionnel</th>
                                        <th className="relative px-6 py-3"><span className="sr-only">Voir</span></th>
                                    </tr>
                                </thead>
                                <tbody className="bg-white divide-y divide-gray-200">
                                    {product.components.map((comp) => (
                                        <tr key={comp.id}>
                                            <td className="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                                {comp.component?.name}
                                            </td>
                                            <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                {comp.quantity}
                                            </td>
                                            <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                 {comp.dimension_mode === 'inherit' && 'Hérité (Identique au kit)'}
                                                 {comp.dimension_mode === 'fixed' && 'Fixe (Défini dans le composant)'}
                                                 {comp.dimension_mode === 'custom' && 'Calculé'}
                                            </td>
                                            <td className="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                                <Link to={`/products/${comp.component_id}`} className="text-brand-600 hover:text-brand-900">Voir</Link>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}

                     {/* Accessories */}
                     {product.accessories && product.accessories.length > 0 && (
                        <div className="bg-white shadow rounded-lg border border-gray-100 overflow-hidden">
                             <div className="px-6 py-4 border-b border-gray-100">
                                <h2 className="text-lg font-medium text-gray-900">Accessoires liés</h2>
                            </div>
                            <ul className="divide-y divide-gray-200">
                                {product.accessories.map((acc) => (
                                    <li key={acc.id} className="px-6 py-4 flex justify-between items-center hover:bg-gray-50">
                                        <div>
                                            <p className="text-sm font-medium text-gray-900">{acc.name}</p>
                                        </div>
                                        <div className="text-sm text-gray-500 font-semibold">
                                            {acc.price} €
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        </div>
                     )}

                </div>
            </div>
        </div>
    );
}
