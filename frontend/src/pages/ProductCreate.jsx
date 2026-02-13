import React, { useState, useEffect } from 'react';
import axios from '../lib/axios';
import { useNavigate, Link } from 'react-router-dom';

export default function ProductCreate() {
    const navigate = useNavigate();
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState(null);

    // Data for dropdowns
    const [categories, setCategories] = useState([]);
    const [materials, setMaterials] = useState([]);
    const [simpleProducts, setSimpleProducts] = useState([]);

    // Form State
    const [formData, setFormData] = useState({
        name: '',
        type: 'simple', // simple | composed
        category_id: '',
        material_id: '',
        description: '',
        base_price: '',
        dimension_schema: 'WH', // WH | HWD | NONE
        dimension_width: '',
        dimension_height: '',
        dimension_depth: '',
        is_component_only: false,
        requires_custom_dimensions: false,
        requires_printing: true,
        cut_time_per_sheet_seconds: '',
        cut_setup_minutes_per_sheet: '',
        cut_time_note: '',
        image: null
    });

    // Kit Components State (for composed products)
    const [components, setComponents] = useState([]);

    // Fetch dependencies
    useEffect(() => {
        const fetchData = async () => {
            try {
                const [catsRes, matsRes, simpleRes] = await Promise.all([
                    axios.get('/categories'),
                    axios.get('/materials'),
                    axios.get('/product-templates/simple')
                ]);
                setCategories(catsRes.data.data || catsRes.data);
                setMaterials(matsRes.data.data || matsRes.data);
                setSimpleProducts(simpleRes.data.data || simpleRes.data);
            } catch (err) {
                console.error("Error loading dependencies:", err);
                setError("Erreur lors du chargement des données. Veuillez rafraîchir.");
            }
        };
        fetchData();
    }, []);

    const handleChange = (e) => {
        const { name, value, type, checked, files } = e.target;
        setFormData(prev => ({
            ...prev,
            [name]: type === 'checkbox' ? checked : (type === 'file' ? files[0] : value)
        }));
    };

    // Components Management
    const addComponent = () => {
        setComponents([
            ...components,
            {
                component_id: '',
                quantity: 1,
                price_override: '',
                dimension_mode: 'inherit', // inherit | same | shrink
                shrink_mm: 10
            }
        ]);
    };

    const removeComponent = (index) => {
        const newComponents = [...components];
        newComponents.splice(index, 1);
        setComponents(newComponents);
    };

    const handleComponentChange = (index, field, value) => {
        const newComponents = [...components];
        newComponents[index][field] = value;
        setComponents(newComponents);
    };

    const handleSubmit = async (e) => {
        e.preventDefault();
        setLoading(true);
        setError(null);

        try {
            const payload = new FormData();
            
            // Append simple fields
            Object.keys(formData).forEach(key => {
                if (key === 'image') {
                    if (formData.image) payload.append('image', formData.image);
                } else if (typeof formData[key] === 'boolean') {
                    payload.append(key, formData[key] ? '1' : '0');
                } else if (formData[key] !== null && formData[key] !== '') {
                     payload.append(key, formData[key]);
                }
            });

            // Clean up dimensions based on schema (server will also validate, but good to be clean)
            if (formData.dimension_schema === 'WH') payload.delete('dimension_depth');
            if (formData.dimension_schema === 'NONE') {
                payload.delete('dimension_width');
                payload.delete('dimension_height');
                payload.delete('dimension_depth');
            }

            // Add components if composed
            if (formData.type === 'composed') {
                components.forEach((c, index) => {
                    payload.append(`component_ids[${index}]`, c.component_id);
                    payload.append(`component_quantities[${index}]`, c.quantity);
                    if (c.price_override) payload.append(`component_price_overrides[${index}]`, c.price_override);
                    payload.append(`component_dimension_modes[${index}]`, c.dimension_mode);
                    if (c.shrink_mm) payload.append(`component_shrink_mms[${index}]`, c.shrink_mm);
                });
            }

            await axios.post('/product-templates', payload, {
                headers: { 'Content-Type': 'multipart/form-data' }
            });
            navigate('/products'); // Redirect to list
        } catch (err) {
            console.error(err);
            setError(err.response?.data?.message || "Une erreur est survenue lors de la création.");
        } finally {
            setLoading(false);
        }
    };

    return (
        <div className="max-w-4xl mx-auto p-6 space-y-8">
             <div className="flex items-center justify-between">
                <div>
                     <h1 className="text-2xl font-bold text-gray-900">➕ Nouveau Produit Catalogue</h1>
                     <p className="text-gray-500 text-sm mt-1">Créez un produit simple ou un kit composé.</p>
                </div>
                <Link to="/products" className="text-gray-600 hover:text-gray-900 font-medium">
                    ← Retour
                </Link>
            </div>

            <div className="bg-white rounded-xl shadow-sm border border-gray-100 p-8">
                {error && (
                   <div className="mb-6 bg-red-50 text-red-700 p-4 rounded-md border border-red-200">
                       {error}
                   </div>
                )}

                <form onSubmit={handleSubmit} className="space-y-8">
                    {/* SECTION 1: IDENTIFICATION */}
                    <div className="space-y-6">
                        <h2 className="text-lg font-semibold text-gray-900 border-b pb-2">Informations Générales</h2>
                        <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div className="col-span-2">
                                <label className="block text-sm font-medium text-gray-700 mb-1">Nom du produit <span className="text-red-500">*</span></label>
                                <input type="text" name="name" autoComplete="off" required value={formData.name} onChange={handleChange} placeholder="Ex: Totem Rectangle 600x1600mm" className="block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm py-2 px-3 border" />
                            </div>

                            <div>
                                <label className="block text-sm font-medium text-gray-700 mb-1">Type de produit <span className="text-red-500">*</span></label>
                                <select name="type" required value={formData.type} onChange={handleChange} className="block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm py-2 px-3 border">
                                    <option value="simple">🔹 Produit simple (vendu seul)</option>
                                    <option value="composed">📦 Produit composé (kit)</option>
                                </select>
                            </div>

                            <div className="col-span-2">
                                <label className="block text-sm font-medium text-gray-700 mb-1">Image du produit</label>
                                <div className="mt-1 flex items-center">
                                    <span className="inline-block h-12 w-12 rounded-md overflow-hidden bg-gray-100 border border-gray-200">
                                        {formData.image ? (
                                            <img src={URL.createObjectURL(formData.image)} alt="Preview" className="h-full w-full object-cover" />
                                        ) : (
                                            <svg className="h-full w-full text-gray-300" fill="currentColor" viewBox="0 0 24 24">
                                                <path d="M24 20.993V24H0v-2.996A14.977 14.977 0 0112.004 15c4.904 0 9.26 2.354 11.996 5.993zM16.002 8.999a4 4 0 11-8 0 4 4 0 018 0z" />
                                            </svg>
                                        )}
                                    </span>
                                    <label htmlFor="image-upload" className="ml-5 bg-white py-2 px-3 border border-gray-300 rounded-md shadow-sm text-sm leading-4 font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-brand-500 cursor-pointer">
                                        <span>Choisir une photo</span>
                                        <input id="image-upload" name="image" type="file" className="sr-only" accept="image/*" onChange={handleChange} />
                                    </label>
                                    <span className="ml-3 text-xs text-gray-500">JPG, PNG, GIF jusqu'à 2Mo</span>
                                </div>
                            </div>

                            <div>
                                <label className="block text-sm font-medium text-gray-700 mb-1">Catégorie <span className="text-red-500">*</span></label>
                                <select name="category_id" required value={formData.category_id} onChange={handleChange} className="block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm py-2 px-3 border">
                                    <option value="">-- Choisir une catégorie --</option>
                                    {categories.map(c => (
                                        <option key={c.id} value={c.id}>{c.name}</option>
                                    ))}
                                </select>
                            </div>

                            {formData.type === 'simple' && (
                                <div className="col-span-2 md:col-span-1">
                                    <label className="block text-sm font-medium text-gray-700 mb-1">Matière <span className="text-red-500">*</span></label>
                                    <select name="material_id" required={formData.type === 'simple'} value={formData.material_id} onChange={handleChange} className="block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm py-2 px-3 border">
                                        <option value="">-- Choisir une matière --</option>
                                        {materials.map(m => (
                                            <option key={m.id} value={m.id}>
                                                {m.name} 
                                                {m.sheet_width && m.sheet_height ? ` (${m.sheet_width}x${m.sheet_height}mm)` : ''} 
                                                {m.specification ? ` - ${m.specification}` : ''}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                            )}
                             

                        </div>

                         {formData.type === 'simple' && (
                            <div className="flex items-center space-x-2 bg-gray-50 p-3 rounded-md border border-gray-200">
                                <input type="checkbox" id="is_component_only" name="is_component_only" checked={formData.is_component_only} onChange={handleChange} className="h-4 w-4 text-brand-600 focus:ring-brand-500 border-gray-300 rounded" />
                                <label htmlFor="is_component_only" className="text-sm text-gray-700 select-none">
                                    <span className="font-medium">Composant uniquement</span> (Ne pas vendre seul, ex: entretoise, renfort)
                                </label>
                            </div>
                        )}
                    </div>

                    {/* SECTION 2: DIMENSIONS */}
                    <div className="space-y-6">
                        <h2 className="text-lg font-semibold text-gray-900 border-b pb-2">Dimensions & Impression</h2>
                        
                        <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                             <div>
                                <label className="block text-sm font-medium text-gray-700 mb-1">Schéma dimensionnel</label>
                                <select name="dimension_schema" value={formData.dimension_schema} onChange={handleChange} className="block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm py-2 px-3 border">
                                    <option value="WH">Largeur / Hauteur (WH)</option>
                                    <option value="HWD">Haut. / Larg. / Prof. (HWD)</option>
                                    <option value="NONE">Pas de dimensions</option>
                                </select>
                            </div>

                             <div className="flex flex-col justify-end space-y-2">
                                <div className="flex items-center space-x-2">
                                    <input type="checkbox" id="requires_custom_dimensions" name="requires_custom_dimensions" checked={formData.requires_custom_dimensions} onChange={handleChange} className="h-4 w-4 text-brand-600 focus:ring-brand-500 border-gray-300 rounded" />
                                    <label htmlFor="requires_custom_dimensions" className="text-sm text-gray-700">Dimensions saisies au devis (sur mesure)</label>
                                </div>
                                <div className="flex items-center space-x-2">
                                    <input type="checkbox" id="requires_printing" name="requires_printing" checked={formData.requires_printing} onChange={handleChange} className="h-4 w-4 text-brand-600 focus:ring-brand-500 border-gray-300 rounded" />
                                    <label htmlFor="requires_printing" className="text-sm text-gray-700">Impression requise</label>
                                </div>
                            </div>
                        </div>

                        {!formData.requires_custom_dimensions && formData.dimension_schema !== 'NONE' && (
                            <div className="grid grid-cols-3 gap-4 bg-gray-50 p-4 rounded-md border border-gray-200">
                                {formData.dimension_schema === 'HWD' ? (
                                    <>
                                        <div><label className="text-xs text-gray-500">Hauteur (mm)</label><input type="number" name="dimension_height" value={formData.dimension_height} onChange={handleChange} className="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm border p-2" /></div>
                                        <div><label className="text-xs text-gray-500">Largeur (mm)</label><input type="number" name="dimension_width" value={formData.dimension_width} onChange={handleChange} className="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm border p-2" /></div>
                                        <div><label className="text-xs text-gray-500">Profondeur (mm)</label><input type="number" name="dimension_depth" value={formData.dimension_depth} onChange={handleChange} className="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm border p-2" /></div>
                                    </>
                                ) : (
                                    <>
                                        <div><label className="text-xs text-gray-500">Largeur (mm)</label><input type="number" name="dimension_width" value={formData.dimension_width} onChange={handleChange} className="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm border p-2" /></div>
                                        <div><label className="text-xs text-gray-500">Hauteur (mm)</label><input type="number" name="dimension_height" value={formData.dimension_height} onChange={handleChange} className="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm border p-2" /></div>
                                    </>
                                )}
                            </div>
                        )}
                    </div>

                    {/* SECTION 3: COMPOSANTS (KIT) */}
                    {formData.type === 'composed' && (
                        <div className="space-y-4">
                            <div className="flex items-center justify-between border-b pb-2">
                                <h2 className="text-lg font-semibold text-gray-900">🧩 Composants du Kit</h2>
                                <button type="button" onClick={addComponent} className="text-sm bg-indigo-100 text-indigo-700 px-3 py-1 rounded-full hover:bg-indigo-200 font-medium">
                                    + Ajouter un composant
                                </button>
                            </div>
                            
                            {components.length === 0 && (
                                <p className="text-gray-500 text-sm italic py-4 text-center bg-gray-50 rounded-lg">Aucun composant ajouté. Cliquez sur le bouton ci-dessus.</p>
                            )}

                            <div className="space-y-3">
                                {components.map((comp, idx) => (
                                    <div key={idx} className="flex flex-wrap md:flex-nowrap items-end gap-3 bg-gray-50 p-3 rounded-lg border border-gray-200 relative group">
                                         <div className="w-full md:w-1/3">
                                            <label className="text-xs text-gray-500 block mb-1">Produit</label>
                                            <select 
                                                value={comp.component_id} 
                                                onChange={(e) => handleComponentChange(idx, 'component_id', e.target.value)}
                                                className="block w-full rounded-md border-gray-300 shadow-sm sm:text-sm py-1.5 px-2 text-sm border"
                                                required
                                            >
                                                <option value="">Choisir...</option>
                                                {simpleProducts.map(p => (
                                                    <option key={p.id} value={p.id}>{p.name}</option>
                                                ))}
                                            </select>
                                         </div>

                                         <div className="w-20">
                                            <label className="text-xs text-gray-500 block mb-1">Qté</label>
                                            <input type="number" min="1" value={comp.quantity} onChange={(e) => handleComponentChange(idx, 'quantity', e.target.value)} className="block w-full rounded-md border-gray-300 shadow-sm sm:text-sm py-1.5 px-2 text-sm border" required />
                                         </div>

                                          <div className="w-32">
                                            <label className="text-xs text-gray-500 block mb-1">Règle Dim.</label>
                                            <select value={comp.dimension_mode} onChange={(e) => handleComponentChange(idx, 'dimension_mode', e.target.value)} className="block w-full rounded-md border-gray-300 shadow-sm sm:text-sm py-1.5 px-2 text-sm border">
                                                <option value="inherit">Hériter</option>
                                                <option value="same">Identique</option>
                                                <option value="shrink">Réduire</option>
                                            </select>
                                         </div>

                                         {comp.dimension_mode === 'shrink' && (
                                             <div className="w-24">
                                                <label className="text-xs text-gray-500 block mb-1">Réduc (mm)</label>
                                                <input type="number" value={comp.shrink_mm} onChange={(e) => handleComponentChange(idx, 'shrink_mm', e.target.value)} className="block w-full rounded-md border-gray-300 shadow-sm sm:text-sm py-1.5 px-2 text-sm border" />
                                             </div>
                                         )}

                                        <button type="button" onClick={() => removeComponent(idx)} className="ml-auto text-red-500 hover:text-red-700 bg-white p-2 rounded-full shadow-sm border border-gray-200">
                                            🗑️
                                        </button>
                                    </div>
                                ))}
                            </div>
                        </div>
                    )}

                    <div className="pt-6 flex justify-end border-t border-gray-100">
                         <button
                            type="submit"
                            disabled={loading}
                            className="bg-brand-600 text-white px-8 py-3 rounded-lg font-bold hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-brand-500 disabled:opacity-50 transition-all shadow-lg transform hover:-translate-y-0.5"
                        >
                            {loading ? 'Création...' : '✅ Créer le Produit'}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    );
}
