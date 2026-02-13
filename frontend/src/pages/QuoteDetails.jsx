import React, { useEffect, useState } from 'react';
import { useParams, Link } from 'react-router-dom';
import axios from '../lib/axios';
import toast from 'react-hot-toast';
import AddItemForm from '../components/quote-steps/AddItemForm';
import PrepressForm from '../components/quote-steps/PrepressForm';
import PlatesForm from '../components/quote-steps/PlatesForm';
import PrintingForm from '../components/quote-steps/PrintingForm';
import CuttingForm from '../components/quote-steps/CuttingForm';
import FinishingForm from '../components/quote-steps/FinishingForm';

const STEPS = [
    { id: 'config', label: '1. Configuration', icon: '🛠️' },
    { id: 'fab', label: '2. Fabrication', icon: '⚙️' },
    { id: 'finish', label: '3. Finitions', icon: '✨' },
];

export default function QuoteDetails() {
    const { id } = useParams();
    const [quote, setQuote] = useState(null);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState(null);
    const [showAddItem, setShowAddItem] = useState(false);
    const [currentStep, setCurrentStep] = useState(0);
    
    const fetchQuote = async () => {
        try {
            const response = await axios.get(`/quotes/${id}`);
            setQuote(response.data.quote);
        } catch (err) {
            setError('Impossible de charger le devis.');
            console.error(err);
        } finally {
            setLoading(false);
        }
    };

    useEffect(() => {
        fetchQuote();
    }, [id]);

    const handleAddItemSuccess = () => {
        setShowAddItem(false);
        fetchQuote(); 
    };

    const handleDeleteItem = async (itemId) => {
        if (!window.confirm('Êtes-vous sûr de vouloir supprimer cet élément ?')) return;
        try {
            await axios.delete(`/quotes/${id}/items/${itemId}`);
            fetchQuote();
            toast.success("Élément supprimé.");
        } catch (err) {
            toast.error('Erreur lors de la suppression.');
        }
    };

    if (loading) return (
        <div className="min-h-screen flex items-center justify-center bg-gray-50">
            <div className="animate-spin rounded-full h-12 w-12 border-b-2 border-brand-600"></div>
        </div>
    );
    
    if (error) return (
        <div className="min-h-screen flex items-center justify-center bg-gray-50">
            <div className="text-center">
                <div className="text-red-500 text-5xl mb-4">⚠️</div>
                <h2 className="text-2xl font-bold text-gray-800 mb-2">Erreur</h2>
                <p className="text-gray-600 mb-6">{error}</p>
                <Link to="/quotes" className="text-brand-600 hover:text-brand-800 font-medium underline">Retour aux devis</Link>
            </div>
        </div>
    );

    if (!quote) return null;

    const StepContent = () => {
        switch (currentStep) {
            case 0: // Configuration
                return (
                    <div className="space-y-12 animate-fadeIn">
                         {/* Products List & Add */}
                        <div className="bg-white rounded-2xl shadow-xl shadow-gray-200/50 border border-gray-100 overflow-hidden">
                            <div className="p-8 border-b border-gray-50 bg-gradient-to-r from-gray-50 to-white flex justify-between items-center">
                                <h2 className="text-xl font-bold text-gray-800 flex items-center gap-3">
                                    <span className="flex items-center justify-center w-8 h-8 rounded-full bg-brand-100 text-brand-600 text-sm shadow-sm">1</span>
                                    Produits du Devis
                                </h2>
                                <button 
                                    onClick={() => setShowAddItem(!showAddItem)}
                                    className="bg-white border border-gray-200 text-gray-700 px-4 py-2 rounded-xl font-medium hover:bg-gray-50 hover:border-gray-300 transition-all shadow-sm flex items-center gap-2"
                                >
                                    {showAddItem ? (
                                        <>
                                            <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M6 18L18 6M6 6l12 12" /></svg>
                                            Annuler
                                        </>
                                    ) : (
                                        <>
                                            <svg className="w-4 h-4 text-brand-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M12 4v16m8-8H4" /></svg>
                                            Ajouter un produit
                                        </>
                                    )}
                                </button>
                            </div>
                            
                            {showAddItem && (
                                <div className="p-8 bg-gray-50/50 border-b border-gray-100 animate-slideDown">
                                    <AddItemForm 
                                        quoteId={quote.id} 
                                        onAdd={handleAddItemSuccess}
                                        onCancel={() => setShowAddItem(false)}
                                    />
                                </div>
                            )}

                            {quote.items && quote.items.length > 0 ? (
                                <div className="divide-y divide-gray-50">
                                    {quote.items.map((item) => (
                                        <div key={item.id} className="p-6 hover:bg-gray-50/50 transition-colors group flex items-start gap-6">
                                            {/* Image Thumbnail - Larger & Shadowed */}
                                            <div className="w-24 h-24 bg-white rounded-xl shadow-sm border border-gray-100 flex-shrink-0 overflow-hidden relative group-hover:shadow-md transition-all">
                                                {item.template?.image_url ? (
                                                    <img src={item.template.image_url} alt={item.template.name} className="w-full h-full object-cover transform group-hover:scale-105 transition-transform duration-500" />
                                                ) : (
                                                    <div className="w-full h-full flex items-center justify-center bg-gray-50 text-gray-300">
                                                        <svg className="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                                                    </div>
                                                )}
                                            </div>

                                            <div className="flex-1 py-1">
                                                <div className="flex justify-between items-start">
                                                    <div>
                                                        <h3 className="text-lg font-bold text-gray-900 mb-1">{item.template?.name || 'Produit inconnu'}</h3>
                                                        {item.template?.description && <p className="text-sm text-gray-500 line-clamp-1">{item.template.description}</p>}
                                                    </div>
                                                    <button 
                                                        onClick={() => handleDeleteItem(item.id)}
                                                        className="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:bg-red-50 hover:text-red-500 transition-all opacity-0 group-hover:opacity-100"
                                                        title="Supprimer"
                                                    >
                                                        <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                                    </button>
                                                </div>
                                                
                                                <div className="mt-4 flex flex-wrap gap-3">
                                                    <div className="inline-flex items-center px-3 py-1 rounded-lg bg-blue-50 text-blue-700 text-sm font-medium border border-blue-100">
                                                        <span className="mr-2 opacity-70">Quantité:</span> {item.quantity}
                                                    </div>
                                                    <div className="inline-flex items-center px-3 py-1 rounded-lg bg-purple-50 text-purple-700 text-sm font-medium border border-purple-100">
                                                        <span className="mr-2 opacity-70">Format:</span> 
                                                        {item.dimensions?.largeur || '-'} x {item.dimensions?.hauteur || '-'} {item.dimensions?.profondeur ? `x ${item.dimensions.profondeur}` : ''} mm
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            ) : (
                                <div className="p-16 text-center flex flex-col items-center justify-center">
                                    <div className="w-16 h-16 bg-gray-50 rounded-2xl flex items-center justify-center mb-4 shadow-sm border border-gray-100">
                                        <svg className="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" /></svg>
                                    </div>
                                    <h3 className="text-lg font-medium text-gray-900">Votre devis est vide</h3>
                                    <p className="text-gray-500 mt-1 max-w-sm mx-auto">Ajoutez votre premier produit pour commencer la configuration technique de ce projet.</p>
                                    <button 
                                        onClick={() => setShowAddItem(true)}
                                        className="mt-6 px-6 py-2.5 bg-brand-600 text-white rounded-xl font-bold hover:bg-brand-700 transition-colors shadow-lg shadow-brand-200"
                                    >
                                        Ajouter un produit
                                    </button>
                                </div>
                            )}
                        </div>

                        {/* Prepress Options (Global) */}
                        {quote.items && quote.items.length > 0 && (
                            <section>
                                <div className="flex items-center gap-3 mb-6 px-2">
                                    <div className="w-10 h-10 rounded-xl bg-orange-100 text-orange-600 flex items-center justify-center shadow-sm">
                                        <svg className="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01" /></svg>
                                    </div>
                                    <div>
                                        <h2 className="text-xl font-bold text-gray-900">Bureau d'études</h2>
                                        <p className="text-sm text-gray-500">Configuration des frais techniques & design</p>
                                    </div>
                                </div>
                                <PrepressForm quote={quote} onUpdate={fetchQuote} />
                            </section>
                        )}
                    </div>
                );
            
            case 1: // Fabrication
                return (
                    <div className="space-y-12 animate-fadeIn">
                        {quote.items.map((item, index) => (
                            <div key={item.id} className="bg-white rounded-2xl shadow-xl shadow-gray-200/50 border border-gray-100 overflow-hidden relative">
                                <div className="absolute top-0 left-0 w-full h-1 bg-gradient-to-r from-blue-500 via-indigo-500 to-purple-500"></div>
                                <div className="bg-white border-b border-gray-100 px-8 py-6 flex items-center gap-5">
                                    <div className="w-12 h-12 bg-gray-50 rounded-xl border border-gray-200 flex items-center justify-center text-xl font-bold text-gray-400 shadow-inner">
                                        {index + 1}
                                    </div>
                                    <div>
                                        <h3 className="text-xl font-bold text-gray-900">{item.template?.name}</h3>
                                        <div className="flex items-center gap-3 mt-1">
                                            <span className="px-2.5 py-0.5 rounded-md bg-gray-100 text-gray-600 text-xs font-medium border border-gray-200">{item.quantity} ex</span>
                                            <span className="text-gray-400 text-sm">•</span>
                                            <span className="text-sm text-gray-500">{item.dimensions?.largeur}x{item.dimensions?.hauteur}mm</span>
                                        </div>
                                    </div>
                                </div>
                                
                                <div className="p-8 space-y-10">
                                    {/* 1. Plates */}
                                    <section>
                                        <div className="flex items-center gap-3 mb-5">
                                            <div className="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center text-sm font-bold border border-indigo-100">A</div>
                                            <h4 className="text-lg font-bold text-gray-800">Calcul de plaques</h4>
                                        </div>
                                        <div className="pl-4 ml-4 border-l-2 border-indigo-50/50">
                                            <PlatesForm quote={quote} item={item} itemIndex={index} onUpdate={fetchQuote} />
                                        </div>
                                    </section>

                                    {/* 2. Printing */}
                                    <section>
                                        <div className="flex items-center gap-3 mb-5">
                                            <div className="w-8 h-8 rounded-lg bg-cyan-50 text-cyan-600 flex items-center justify-center text-sm font-bold border border-cyan-100">B</div>
                                            <h4 className="text-lg font-bold text-gray-800">Impression</h4>
                                        </div>
                                        <div className="pl-4 ml-4 border-l-2 border-cyan-50/50">
                                            <PrintingForm quote={quote} item={item} itemIndex={index} onUpdate={fetchQuote} />
                                        </div>
                                    </section>

                                    {/* 3. Cutting */}
                                    <section>
                                        <div className="flex items-center gap-3 mb-5">
                                            <div className="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center text-sm font-bold border border-amber-100">C</div>
                                            <h4 className="text-lg font-bold text-gray-800">Découpe</h4>
                                        </div>
                                        <div className="pl-4 ml-4 border-l-2 border-amber-50/50">
                                            <CuttingForm quote={quote} item={item} itemIndex={index} onUpdate={fetchQuote} />
                                        </div>
                                    </section>
                                </div>
                            </div>
                        ))}
                    </div>
                );

            case 2: // Finitions
                return (
                    <div className="space-y-8 animate-fadeIn">
                         <div className="bg-white rounded-2xl shadow-xl shadow-gray-200/50 border border-gray-100 overflow-hidden">
                            <div className="p-8 border-b border-gray-50 flex items-center gap-4">
                                <div className="w-12 h-12 rounded-xl bg-purple-100 text-purple-600 flex items-center justify-center shadow-sm">
                                    <span className="text-2xl">📦</span>
                                </div>
                                <div>
                                    <h2 className="text-xl font-bold text-gray-900">Façonnage & Conditionnement</h2>
                                    <p className="text-sm text-gray-500">Options finales et emballage</p>
                                </div>
                            </div>
                            <div className="p-8">
                                <FinishingForm quote={quote} onUpdate={fetchQuote} />
                            </div>
                        </div>
                    </div>
                );
            default: return null;
        }
    };

    return (
        <div className="min-h-screen bg-gray-50/50 pb-32">
            <div className="max-w-6xl mx-auto px-4 sm:px-6 py-8 space-y-8">
                
                {/* Header / Stepper - COMPACTED & STATIC */}
                <div className="bg-white rounded-2xl shadow-xl shadow-gray-200/60 border border-gray-100 p-5 mb-8 relative z-30">
                    <div className="flex items-center justify-between mb-6">
                         <div className="flex items-center gap-4">
                            <Link to="/quotes" className="w-8 h-8 flex items-center justify-center rounded-xl bg-gray-50 text-gray-500 hover:bg-gray-100 hover:text-gray-900 transition-all">
                                <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" /></svg>
                            </Link>
                            <div>
                                <h1 className="text-2xl font-extrabold text-gray-900 tracking-tight flex items-center gap-3">
                                    Devis #{quote.id}
                                    <span className={`px-2 py-0.5 rounded-full text-xs font-bold uppercase tracking-wider ${quote.status === 'draft' ? 'bg-gray-100 text-gray-600' : 'bg-green-100 text-green-700'}`}>
                                        {quote.status}
                                    </span>
                                </h1>
                                <p className="text-xs text-gray-500 mt-0.5">Édition et cacluls techniques</p>
                            </div>
                        </div>
                        {/* Actions */}
                        <div className="flex gap-2">
                            <button className="px-4 py-2 text-xs font-bold text-gray-700 bg-white border border-gray-200 hover:bg-gray-50 rounded-lg transition-all shadow-sm">
                                📄 Aperçu PDF
                            </button>
                            <button className="px-4 py-2 text-xs font-bold text-white bg-gray-900 hover:bg-black rounded-lg transition-all shadow-lg hover:shadow-xl hover:-translate-y-0.5 transform">
                                ✅ Valider
                            </button>
                        </div>
                    </div>

                    {/* Stepper */}
                    <div className="relative px-4">
                        <div className="absolute top-[26px] left-0 w-full h-1 bg-gray-100 rounded-full overflow-hidden">
                             <div 
                                className="h-full bg-brand-500 transition-all duration-500 ease-out"
                                style={{ width: `${(currentStep / (STEPS.length - 1)) * 100}%` }}
                             ></div>
                        </div>
                        <div className="relative flex justify-between">
                            {STEPS.map((step, index) => {
                                const isActive = index === currentStep;
                                const isCompleted = index < currentStep;
                                
                                return (
                                    <button 
                                        key={step.id}
                                        onClick={() => setCurrentStep(index)}
                                        disabled={quote.items.length === 0}
                                        className={`group flex flex-col items-center focus:outline-none transition-all duration-300 ${quote.items.length === 0 ? 'opacity-50 cursor-not-allowed' : ''}`}
                                    >
                                        <div className={`w-14 h-14 rounded-2xl flex items-center justify-center text-2xl shadow-lg transition-all duration-500 z-10 border-4 relative overflow-hidden
                                            ${isActive 
                                                ? 'bg-brand-600 text-white border-white ring-4 ring-brand-100 scale-110 shadow-brand-200' 
                                                : isCompleted 
                                                    ? 'bg-green-500 text-white border-white ring-4 ring-green-100' 
                                                    : 'bg-white text-gray-300 border-gray-100 hover:border-gray-200'}`}
                                        >
                                            <div className={`absolute inset-0 bg-black/10 transition-opacity duration-300 ${isActive ? 'opacity-0' : 'opacity-0'}`}></div>
                                            {isCompleted ? (
                                                <svg className="w-6 h-6 animate-scaleIn" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="3" d="M5 13l4 4L19 7" /></svg>
                                            ) : (
                                                step.icon
                                            )}
                                        </div>
                                        <span className={`mt-4 text-sm font-bold tracking-wide transition-all duration-300 ${isActive ? 'text-brand-800 transform scale-105' : isCompleted ? 'text-green-700' : 'text-gray-400'}`}>
                                            {step.label}
                                        </span>
                                    </button>
                                );
                            })}
                        </div>
                    </div>
                </div>

                {/* Content Area */}
                <div className="min-h-[400px]">
                    <StepContent />
                </div>

                {/* Navigation Footer - COMPACTED */}
                <div className="fixed bottom-0 left-0 w-full bg-white/90 backdrop-blur-md border-t border-gray-200 py-2 px-4 z-50 shadow-[0_-5px_15px_rgba(0,0,0,0.05)]">
                    <div className="max-w-5xl mx-auto flex justify-between items-center">
                        <button 
                            onClick={() => setCurrentStep(Math.max(0, currentStep - 1))}
                            disabled={currentStep === 0}
                            className="px-4 py-2 rounded-lg font-bold text-sm text-gray-600 hover:bg-gray-100/80 disabled:opacity-30 disabled:hover:bg-transparent transition-all flex items-center gap-2"
                        >
                            ← Précédent
                        </button>
                        
                        <div className="flex gap-2">
                             {STEPS.map((_, idx) => (
                                 <div key={idx} className={`w-1.5 h-1.5 rounded-full transition-colors ${idx === currentStep ? 'bg-brand-600' : 'bg-gray-200'}`}></div>
                             ))}
                        </div>

                        <button 
                            onClick={() => setCurrentStep(Math.min(STEPS.length - 1, currentStep + 1))}
                            disabled={currentStep === STEPS.length - 1 || quote.items.length === 0}
                            className="px-6 py-2 rounded-lg font-bold text-sm text-white bg-brand-600 hover:bg-brand-700 shadow-md shadow-brand-500/30 disabled:opacity-50 disabled:shadow-none transition-all transform hover:-translate-y-0.5 active:translate-y-0 flex items-center gap-2"
                        >
                            Suivant <span className="text-base">→</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    );
}
