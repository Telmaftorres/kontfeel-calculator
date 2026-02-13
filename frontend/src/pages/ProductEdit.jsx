import React, { useState, useEffect } from 'react';
import axios from '../lib/axios';
import { useNavigate, useParams, Link } from 'react-router-dom';

export default function ProductEdit() {
    const { id } = useParams();
    const navigate = useNavigate();
    const [loading, setLoading] = useState(true);
    const [saving, setSaving] = useState(false);
    const [error, setError] = useState(null);

    // Form Data
    const [formData, setFormData] = useState({
        name: '',
        type: 'simple', // simple, composed
        category_id: '',
        material_id: '',
        description: '',
        base_price: '',
        dimension_schema: 'WH', // WH, HWD, NONE
        dimension_width: '',
        dimension_height: '',
        dimension_depth: '',
        is_component_only: false,
        requires_custom_dimensions: false,
        requires_printing: true,
        // Cutting info
        cut_time_per_sheet_seconds: '',
        cut_setup_minutes_per_sheet: '',
        cut_time_note: '',
        image: null,
        image_url: null
    });

    // Lists for dropdowns
    const [categories, setCategories] = useState([]);
    const [materials, setMaterials] = useState([]);
    const [simpleProducts, setSimpleProducts] = useState([]);

    // Dynamic Components List (for Kits)
    const [components, setComponents] = useState([
        { id: Date.now(), component_id: '', quantity: 1, price_override: '', dimension_mode: 'inherit', shrink_mm: '10' }
    ]);

    useEffect(() => {
        const fetchData = async () => {
            try {
                // Fetch product and dependencies in parallel
                const [productRes, catsRes, matsRes, simpleRes] = await Promise.all([
                    axios.get(`/product-templates/${id}`),
                    axios.get('/categories'),
                    axios.get('/materials'),
                    axios.get('/product-templates/simple')
                ]);

                const product = productRes.data.data || productRes.data;
                const cats = catsRes.data.data || catsRes.data;
                const mats = matsRes.data.data || matsRes.data;
                const simples = simpleRes.data.data || simpleRes.data;

                setCategories(Array.isArray(cats) ? cats : []);
                setMaterials(Array.isArray(mats) ? mats : []);
                setSimpleProducts(Array.isArray(simples) ? simples : []);

                // Parse default dimensions
                let width = '';
                let height = '';
                let depth = '';
                if (product.default_dimensions) {
                    width = product.default_dimensions.largeur || '';
                    height = product.default_dimensions.hauteur || '';
                    depth = product.default_dimensions.profondeur || '';
                }

                setFormData({
                    name: product.name || '',
                    type: product.type || 'simple',
                    category_id: product.category_id || '',
                    material_id: product.material_id || '',
                    description: product.description || '',
                    base_price: product.base_price || '',
                    dimension_schema: product.dimension_schema || 'WH',
                    dimension_width: width,
                    dimension_height: height,
                    dimension_depth: depth,
                    is_component_only: !!product.is_component_only,
                    requires_custom_dimensions: !!product.requires_custom_dimensions,
                    requires_printing: product.requires_printing !== undefined ? !!product.requires_printing : true,
                    cut_time_per_sheet_seconds: product.cut_time_per_sheet_seconds || '',
                    cut_setup_minutes_per_sheet: product.cut_setup_minutes_per_sheet || '',
                    cut_time_note: product.cut_time_note || '',
                    image_url: product.image_url || null,
                    image: null // Reset file input
                });

                // Populate components if composed
                if (product.components && product.components.length > 0) {
                    const mappedComponents = product.components.map(c => ({
                        id: c.id, // Using existing ID for key
                        component_id: c.component_id,
                        quantity: c.quantity,
                        price_override: c.price_override || '',
                        dimension_mode: c.dimension_mode || 'inherit',
                        shrink_mm: c.shrink_mm || '10'
                    }));
                    setComponents(mappedComponents);
                }

            } catch (err) {
                console.error("Error loading product data:", err);
                setError("Impossible de charger le produit.");
            } finally {
                setLoading(false);
            }
        };

        fetchData();
    }, [id]);

    const handleChange = (e) => {
        const { name, value, type, checked, files } = e.target;
        setFormData(prev => ({
            ...prev,
            [name]: type === 'checkbox' ? checked : (type === 'file' ? files[0] : value)
        }));
    };

    // Component Handlers
    const addComponent = () => {
        setComponents([...components, { id: Date.now(), component_id: '', quantity: 1, price_override: '', dimension_mode: 'inherit', shrink_mm: '10' }]);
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
        setSaving(true);
        setError(null);

        // Prepare payload matches API expectations
        const payload = new FormData();
        payload.append('_method', 'PUT'); // Spoof PUT method for Laravel multipart

        // Append simple fields
        Object.keys(formData).forEach(key => {
            if (key === 'image') {
                if (formData.image instanceof File) {
                    payload.append('image', formData.image);
                }
            } else if (key !== 'image_url') { // Don't send image_url back
                if (typeof formData[key] === 'boolean') {
                    payload.append(key, formData[key] ? '1' : '0');
                } else if (formData[key] !== null && formData[key] !== undefined) {
                     payload.append(key, formData[key]);
                }
            }
        });

         // Force integer conversion for IDs
        payload.set('category_id', parseInt(formData.category_id));
        if (formData.material_id) payload.set('material_id', parseInt(formData.material_id));

        // If composed, attach component arrays
        if (formData.type === 'composed') {
             components.forEach((c, index) => {
                payload.append(`component_ids[${index}]`, c.component_id);
                payload.append(`component_quantities[${index}]`, c.quantity);
                if (c.price_override) payload.append(`component_price_overrides[${index}]`, c.price_override);
                payload.append(`component_dimension_modes[${index}]`, c.dimension_mode);
                if (c.shrink_mm) payload.append(`component_shrink_mms[${index}]`, c.shrink_mm);
            });
        } else {
             // If simple, ensure we don't send component data that might confused backend validation? 
             // Actually backend handles it, but good to be clean.
             // Also need to handle "empty" components if converting from composed to simple?
             // For now assuming Type switch clears components in state or backend ignores them.
        }

        try {
            await axios.post(`/product-templates/${id}`, payload, {
                headers: { 'Content-Type': 'multipart/form-data' }
            });
            navigate('/products');
        } catch (err) {
            console.error("Error saving product:", err);
            setError(err.response?.data?.message || "Une erreur est survenue lors de la sauvegarde.");
        } finally {
            setSaving(false);
        }
    };

    if (loading) return <div className="p-8 text-center">Chargement...</div>;

    return (
        <div className="max-w-4xl mx-auto p-6 space-y-6">
            <div className="flex items-center justify-between">
                <h1 className="text-2xl font-bold text-gray-900">✏️ Modifier le Produit</h1>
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
                    {/* 1. Basic Info */}
                    <div>
                        <h3 className="text-lg font-medium text-gray-900 mb-4 pb-2 border-b border-gray-100">Informations de base</h3>
                        <div className="grid grid-cols-1 gap-6 sm:grid-cols-2">
                             <div className="col-span-2">
                                <label className="block text-sm font-medium text-gray-700 mb-1">Nom du produit <span className="text-red-500">*</span></label>
                                <input type="text" name="name" autoComplete="off" required value={formData.name} onChange={handleChange} className="block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm py-2 px-3 border" />
                            </div>

                            <div>
                                <label className="block text-sm font-medium text-gray-700 mb-1">Type de produit</label>
                                <select name="type" value={formData.type} onChange={handleChange} className="block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm py-2 px-3 border">
                                    <option value="simple">Produit Simple (Matière)</option>
                                    <option value="composed">Kit (Assemblage)</option>
                                </select>
                            </div>

                            <div className="col-span-2">
                                <label className="block text-sm font-medium text-gray-700 mb-1">Image du produit</label>
                                <div className="mt-1 flex items-center">
                                    <span className="inline-block h-12 w-12 rounded-md overflow-hidden bg-gray-100 border border-gray-200">
                                        {formData.image ? (
                                            <img src={URL.createObjectURL(formData.image)} alt="New Preview" className="h-full w-full object-cover" />
                                        ) : formData.image_url ? (
                                            <img src={formData.image_url} alt="Current" className="h-full w-full object-cover" />
                                        ) : (
                                            <svg className="h-full w-full text-gray-300" fill="currentColor" viewBox="0 0 24 24">
                                                <path d="M24 20.993V24H0v-2.996A14.977 14.977 0 0112.004 15c4.904 0 9.26 2.354 11.996 5.993zM16.002 8.999a4 4 0 11-8 0 4 4 0 018 0z" />
                                            </svg>
                                        )}
                                    </span>
                                    <label htmlFor="image-upload" className="ml-5 bg-white py-2 px-3 border border-gray-300 rounded-md shadow-sm text-sm leading-4 font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-brand-500 cursor-pointer">
                                        <span>{formData.image_url ? "Changer la photo" : "Ajouter une photo"}</span>
                                        <input id="image-upload" name="image" type="file" className="sr-only" accept="image/*" onChange={handleChange} />
                                    </label>
                                    <span className="ml-3 text-xs text-gray-500">JPG, PNG, GIF jusqu'à 2Mo</span>
                                </div>
                            </div>

                            <div>
                                <label className="block text-sm font-medium text-gray-700 mb-1">Catégorie <span className="text-red-500">*</span></label>
                                <select name="category_id" required value={formData.category_id} onChange={handleChange} className="block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm py-2 px-3 border">
                                    <option value="">Sélectionner une catégorie</option>
                                    {categories.map(cat => (
                                        <option key={cat.id} value={cat.id}>{cat.name}</option>
                                    ))}
                                </select>
                            </div>

                             {formData.type === 'simple' && (
                                <div className="col-span-2">
                                    <label className="block text-sm font-medium text-gray-700 mb-1">Matière associée <span className="text-red-500">*</span></label>
                                    <select name="material_id" required value={formData.material_id} onChange={handleChange} className="block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm py-2 px-3 border">
                                        <option value="">Sélectionner une matière</option>
                                        {materials.map(mat => (
                                            <option key={mat.id} value={mat.id}>
                                                {mat.name}
                                                {mat.sheet_width && mat.sheet_height ? ` (${mat.sheet_width}x${mat.sheet_height}mm)` : ''}
                                                {mat.specification ? ` - ${mat.specification}` : ''}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                            )}
                        </div>
                    </div>

                    {/* 2. Dimensions */}
                    <div>
                         <h3 className="text-lg font-medium text-gray-900 mb-4 pb-2 border-b border-gray-100">Dimensions par défaut</h3>
                         <div className="grid grid-cols-1 gap-6 sm:grid-cols-3">
                            <div className="sm:col-span-3">
                                <label className="block text-sm font-medium text-gray-700 mb-1">Schéma de dimensions</label>
                                <select name="dimension_schema" value={formData.dimension_schema} onChange={handleChange} className="block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm py-2 px-3 border">
                                    <option value="WH">Largeur x Hauteur (2D - Panneaux)</option>
                                    <option value="HWD">Hauteur x Largeur x Profondeur (3D - Objets)</option>
                                    <option value="NONE">Aucune dimension</option>
                                </select>
                            </div>

                            {formData.dimension_schema !== 'NONE' && (
                                <>
                                    { (formData.dimension_schema === 'WH' || formData.dimension_schema === 'HWD') &&
                                        <div className="col-span-1">
                                            <label className="block text-sm font-medium text-gray-700 mb-1">Largeur (mm)</label>
                                            <input type="number" name="dimension_width" value={formData.dimension_width} onChange={handleChange} className="block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm py-2 px-3 border" />
                                        </div>
                                    }
                                    { (formData.dimension_schema === 'WH' || formData.dimension_schema === 'HWD') &&
                                        <div className="col-span-1">
                                            <label className="block text-sm font-medium text-gray-700 mb-1">Hauteur (mm)</label>
                                            <input type="number" name="dimension_height" value={formData.dimension_height} onChange={handleChange} className="block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm py-2 px-3 border" />
                                        </div>
                                    }
                                    { formData.dimension_schema === 'HWD' &&
                                        <div className="col-span-1">
                                            <label className="block text-sm font-medium text-gray-700 mb-1">Profondeur (mm)</label>
                                            <input type="number" name="dimension_depth" value={formData.dimension_depth} onChange={handleChange} className="block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm py-2 px-3 border" />
                                        </div>
                                    }
                                </>
                            )}
                         </div>
                    </div>

                    {/* 3. Kit Components */}
                    {formData.type === 'composed' && (
                        <div>
                            <h3 className="text-lg font-medium text-gray-900 mb-4 pb-2 border-b border-gray-100 flex justify-between items-center">
                                <span>Composants du Kit</span>
                                <button type="button" onClick={addComponent} className="text-sm bg-gray-100 text-gray-700 px-3 py-1 rounded hover:bg-gray-200">
                                    + Ajouter un composant
                                </button>
                            </h3>
                            
                            <div className="space-y-4">
                                {components.map((comp, index) => (
                                    <div key={comp.id} className="bg-gray-50 p-4 rounded-lg border border-gray-200">
                                        <div className="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
                                            <div className="md:col-span-4">
                                                <label className="block text-xs font-medium text-gray-500 mb-1">Produit</label>
                                                <select
                                                    value={comp.component_id}
                                                    onChange={(e) => handleComponentChange(index, 'component_id', e.target.value)}
                                                    className="block w-full rounded-md border-gray-300 text-sm py-1.5"
                                                >
                                                    <option value="">Choisir...</option>
                                                    {simpleProducts.map(p => (
                                                        <option key={p.id} value={p.id}>{p.name}</option>
                                                    ))}
                                                </select>
                                            </div>
                                            <div className="md:col-span-2">
                                                <label className="block text-xs font-medium text-gray-500 mb-1">Qté</label>
                                                <input
                                                    type="number"
                                                    value={comp.quantity}
                                                    onChange={(e) => handleComponentChange(index, 'quantity', e.target.value)}
                                                    className="block w-full rounded-md border-gray-300 text-sm py-1.5"
                                                />
                                            </div>
                                            <div className="md:col-span-2">
                                                <label className="block text-xs font-medium text-gray-500 mb-1">Mode Dim.</label>
                                                <select
                                                    value={comp.dimension_mode}
                                                    onChange={(e) => handleComponentChange(index, 'dimension_mode', e.target.value)}
                                                    className="block w-full rounded-md border-gray-300 text-sm py-1.5"
                                                >
                                                    <option value="inherit">Identique</option>
                                                    <option value="shrink">Réduit (Shrink)</option>
                                                    <option value="fixed">Fixe</option>
                                                </select>
                                            </div>
                                            <div className="md:col-span-2">
                                                 {comp.dimension_mode === 'shrink' && (
                                                    <>
                                                        <label className="block text-xs font-medium text-gray-500 mb-1">Réduction (mm)</label>
                                                        <input
                                                            type="number"
                                                            value={comp.shrink_mm}
                                                            onChange={(e) => handleComponentChange(index, 'shrink_mm', e.target.value)}
                                                            className="block w-full rounded-md border-gray-300 text-sm py-1.5"
                                                        />
                                                    </>
                                                 )}
                                            </div>
                                            <div className="md:col-span-2 flex justify-end">
                                                <button type="button" onClick={() => removeComponent(index)} className="text-red-600 hover:text-red-800 text-sm">
                                                    Supprimer
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                ))}
                                {components.length === 0 && <p className="text-sm text-gray-500 italic">Aucun composant ajouté.</p>}
                            </div>
                        </div>
                    )}

                    {/* 4. Pricing & Options */}
                    <div>
                        <h3 className="text-lg font-medium text-gray-900 mb-4 pb-2 border-b border-gray-100">Options</h3>
                        <div className="grid grid-cols-1 gap-6 sm:grid-cols-2">

                            
                            <div className="sm:col-span-2 space-y-3">
                                <div className="flex items-center">
                                    <input id="is_component_only" name="is_component_only" type="checkbox" checked={formData.is_component_only} onChange={handleChange} className="h-4 w-4 text-brand-600 border-gray-300 rounded" />
                                    <label htmlFor="is_component_only" className="ml-2 block text-sm text-gray-900">Composant uniquement</label>
                                </div>
                                <div className="flex items-center">
                                    <input id="requires_printing" name="requires_printing" type="checkbox" checked={formData.requires_printing} onChange={handleChange} className="h-4 w-4 text-brand-600 border-gray-300 rounded" />
                                    <label htmlFor="requires_printing" className="ml-2 block text-sm text-gray-900">Nécessite une impression</label>
                                </div>
                            </div>
                        </div>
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
