import React, { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import CalculatorService from '../services/calculatorService';
import axios from '../lib/axios';

export default function Dashboard() {
    const [stats, setStats] = useState({
        totalQuotes: 0,
        pendingQuotes: 0,
        validatedQuotes: 0,
        productsCount: 0
    });
    const [recentQuotes, setRecentQuotes] = useState([]);
    const [loading, setLoading] = useState(true);

    useEffect(() => {
        const loadDashboardData = async () => {
            try {
                // Fetch basic data (in a real app, a dedicated /dashboard endpoint is better)
                // Here we'll fetch quotes and calculate client-side for now
                const quotesRes = await axios.get('/quotes');
                const quotes = quotesRes.data.data || [];
                
                // Sort by date desc (assuming id or created_at is good proxy)
                // If created_at is string, might need parsing. 
                // Let's assume ID desc for simplicity or if created_at exists
                const sorted = [...quotes].sort((a, b) => b.id - a.id).slice(0, 5);
                setRecentQuotes(sorted);

                const pending = quotes.filter(q => q.status === 'draft' || q.status === 'pending').length;
                const validated = quotes.filter(q => q.status === 'validated' || q.status === 'accepted').length;

                // Products count (optional, might be heavy if many products, skip if slow)
                // const productsRes = await axios.get('/product-templates'); 
                // setStats(...) 

                setStats({
                    totalQuotes: quotes.length,
                    pendingQuotes: pending,
                    validatedQuotes: validated,
                    productsCount: 0 // placeholder
                });

            } catch (err) {
                console.error("Dashboard load error", err);
            } finally {
                setLoading(false);
            }
        };

        loadDashboardData();
    }, []);

    const QuickActionCard = ({ to, icon, title, desc, color }) => (
        <Link to={to} className="block group relative overflow-hidden bg-white p-6 rounded-2xl shadow-sm border border-gray-100 hover:shadow-md transition-all hover:-translate-y-1">
            <div className={`absolute top-0 right-0 p-4 opacity-10 group-hover:opacity-20 transition-opacity text-6xl ${color}`}>
                {icon}
            </div>
            <div className="relative z-10">
                <div className={`w-12 h-12 rounded-xl flex items-center justify-center text-2xl mb-4 ${color.replace('text-', 'bg-').replace('600', '100')} ${color}`}>
                    {icon}
                </div>
                <h3 className="text-lg font-bold text-gray-900 mb-1">{title}</h3>
                <p className="text-sm text-gray-500">{desc}</p>
            </div>
        </Link>
    );

    const StatCard = ({ label, value, icon, color }) => (
        <div className="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 flex items-center justify-between">
            <div>
                <p className="text-sm font-medium text-gray-500 mb-1">{label}</p>
                <div className="text-3xl font-bold text-gray-900">{value}</div>
            </div>
            <div className={`w-12 h-12 rounded-full flex items-center justify-center text-xl ${color.replace('text-', 'bg-').replace('600', '100')} ${color}`}>
                {icon}
            </div>
        </div>
    );

    return (
        <div className="space-y-8 pb-10">
            {/* Header */}
            <div className="flex flex-col md:flex-row md:items-end justify-between gap-4">
                <div>
                    <h1 className="text-3xl font-bold text-gray-900">👋 Bonjour,</h1>
                    <p className="text-gray-500 mt-1">Voici un aperçu de votre activité sur Kontfeel Calculator.</p>
                </div>
                <div className="flex gap-3">
                     <Link to="/quotes/create" className="px-5 py-2.5 bg-brand-600 text-white font-medium rounded-lg shadow-sm hover:bg-brand-700 transition-colors flex items-center gap-2">
                        <span>+</span> Nouveau Devis
                     </Link>
                </div>
            </div>

            {/* KPIs */}
            <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
                <StatCard 
                    label="Total Devis" 
                    value={loading ? '-' : stats.totalQuotes} 
                    icon="📄" 
                    color="text-blue-600" 
                />
                <StatCard 
                    label="En Cours / Brouillon" 
                    value={loading ? '-' : stats.pendingQuotes} 
                    icon="⏳" 
                    color="text-orange-600" 
                />
                <StatCard 
                    label="Validés" 
                    value={loading ? '-' : stats.validatedQuotes} 
                    icon="✅" 
                    color="text-green-600" 
                />
            </div>

            {/* Main Sections */}
            <div className="grid grid-cols-1 lg:grid-cols-3 gap-8">
                
                {/* Left: Quick Actions */}
                <div className="lg:col-span-2 space-y-6">
                    <h2 className="text-xl font-bold text-gray-800">Accès Rapide</h2>
                    <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <QuickActionCard 
                            to="/quotes/create" 
                            icon="✨" 
                            title="Créer un Devis" 
                            desc="Lancer un nouveau chiffrage complet." 
                            color="text-brand-600"
                        />
                        <QuickActionCard 
                            to="/quotes" 
                            icon="📂" 
                            title="Mes Devis" 
                            desc="Consulter l'historique et les statuts." 
                            color="text-blue-600"
                        />
                         <QuickActionCard 
                            to="/products" 
                            icon="📦" 
                            title="Produits" 
                            desc="Gérer le catalogue de produits." 
                            color="text-purple-600"
                        />
                         <QuickActionCard 
                            to="/materials" 
                            icon="📜" 
                            title="Matières" 
                            desc="Configurer les supports d'impression." 
                            color="text-emerald-600"
                        />
                    </div>
                </div>

                {/* Right: Recent Items */}
                <div className="space-y-6">
                    <div className="flex items-center justify-between">
                        <h2 className="text-xl font-bold text-gray-800">Récents</h2>
                        <Link to="/quotes" className="text-sm text-brand-600 font-medium hover:underline">Voir tout</Link>
                    </div>
                    
                    <div className="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                        {loading ? (
                            <div className="p-8 text-center text-gray-400">Chargement...</div>
                        ) : recentQuotes.length === 0 ? (
                             <div className="p-8 text-center text-gray-400">Aucun devis récent.</div>
                        ) : (
                            <div className="divide-y divide-gray-100">
                                {recentQuotes.map(q => (
                                    <Link key={q.id} to={`/quotes/${q.id}`} className="block p-4 hover:bg-gray-50 transition-colors">
                                        <div className="flex justify-between items-start mb-1">
                                            <span className="font-semibold text-gray-900">Devis #{q.id}</span>
                                            <span className={`text-[10px] px-2 py-0.5 rounded-full uppercase tracking-wide font-bold 
                                                ${q.status === 'draft' ? 'bg-gray-100 text-gray-600' : 'bg-blue-100 text-blue-700'}`}>
                                                {q.status}
                                            </span>
                                        </div>
                                        <div className="text-sm text-gray-500">
                                            {q.items_count || (q.items ? q.items.length : 0)} articles • {new Date(q.created_at).toLocaleDateString()}
                                        </div>
                                    </Link>
                                ))}
                            </div>
                        )}
                        <div className="p-3 bg-gray-50 border-t border-gray-100 text-center">
                            <Link to="/quotes" className="text-xs font-medium text-gray-500 hover:text-gray-800">Voir l'historique complet</Link>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    );
}
