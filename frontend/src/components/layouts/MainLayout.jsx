import React from 'react';
import { Link, Outlet, useLocation } from 'react-router-dom';
import { Toaster } from 'react-hot-toast';

export default function MainLayout() {
    const location = useLocation();

    const isActive = (path) => {
        return location.pathname.startsWith(path) ? 'bg-brand-50 text-brand-700 font-medium' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900';
    };

    return (
        <div className="min-h-screen bg-gray-50 font-sans flex text-gray-900">
            <Toaster position="top-right" />
            {/* Sidebar */}

            <aside className="w-64 bg-white border-r border-gray-200 fixed h-full overflow-y-auto hidden md:flex flex-col z-10">
                <div className="h-16 flex items-center px-6 border-b border-gray-100">
                    <Link to="/" className="text-2xl font-bold bg-clip-text text-transparent bg-gradient-to-r from-brand-600 to-brand-800">
                        Kontfeel
                    </Link>
                </div>

                <nav className="flex-1 px-4 py-6 space-y-8">
                    {/* Section Commerciale */}
                    <div>
                        <h3 className="px-2 text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2">
                            Commercial
                        </h3>
                        <div className="space-y-1">
                            <Link to="/quotes" className={`group flex items-center px-2 py-2 text-sm rounded-md transition-colors ${isActive('/quotes') && !location.pathname.includes('/create') ? 'bg-brand-50 text-brand-700 font-medium' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900'}`}>
                                <span className="mr-3 text-lg">📄</span>
                                Mes Devis
                            </Link>
                            <Link to="/quotes/create" className={`group flex items-center px-2 py-2 text-sm rounded-md transition-colors ${location.pathname.includes('/quotes/create') ? 'bg-brand-50 text-brand-700 font-medium' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900'}`}>
                                <span className="mr-3 text-lg">🧮</span>
                                Calculateur
                            </Link>
                        </div>
                    </div>

                    {/* Section Base de Données */}
                    <div>
                        <h3 className="px-2 text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2">
                            Base de Données
                        </h3>
                        <div className="space-y-1">
                            <Link to="/products" className={`group flex items-center px-2 py-2 text-sm rounded-md transition-colors ${isActive('/products')}`}>
                                <span className="mr-3 text-lg">📦</span>
                                Produits
                            </Link>
                            <Link to="/categories" className={`group flex items-center px-2 py-2 text-sm rounded-md transition-colors ${isActive('/categories')}`}>
                                <span className="mr-3 text-lg">📂</span>
                                Catégories
                            </Link>
                            <Link to="/materials" className={`group flex items-center px-2 py-2 text-sm rounded-md transition-colors ${isActive('/materials')}`}>
                                <span className="mr-3 text-lg">📜</span>
                                Matières
                            </Link>

                            <Link to="/printing" className={`group flex items-center px-2 py-2 text-sm rounded-md transition-colors ${isActive('/printing')}`}>
                                <span className="mr-3 text-lg">🖨️</span>
                                Impression
                            </Link>
                            <Link to="/transport" className={`group flex items-center px-2 py-2 text-sm rounded-md transition-colors ${isActive('/transport')}`}>
                                <span className="mr-3 text-lg">🚚</span>
                                Transports
                            </Link>
                             <Link to="/accessories" className={`group flex items-center px-2 py-2 text-sm rounded-md transition-colors ${isActive('/accessories')}`}>
                                <span className="mr-3 text-lg">🔌</span>
                                Accessoires
                            </Link>
                            <Link to="/consumables" className={`group flex items-center px-2 py-2 text-sm rounded-md transition-colors ${isActive('/consumables')}`}>
                                <span className="mr-3 text-lg">🧩</span>
                                Consommables
                            </Link>
                             <Link to="/suppliers" className={`group flex items-center px-2 py-2 text-sm rounded-md transition-colors ${isActive('/suppliers')}`}>
                                <span className="mr-3 text-lg">🏭</span>
                                Fournisseurs
                            </Link>
                        </div>
                    </div>
                </nav>

                <div className="p-4 border-t border-gray-100">
                    <div className="px-2 py-2 text-sm text-gray-500">
                        v2.0.0 (React)
                    </div>
                </div>
            </aside>

            {/* Mobile Header (visible on small screens only) */}
             <div className="md:hidden fixed w-full bg-white z-20 border-b border-gray-200 h-16 flex items-center justify-between px-4">
                 <Link to="/" className="text-xl font-bold text-gray-800">Kontfeel</Link>
                 <button className="text-gray-500 hover:text-gray-700">
                     <span className="sr-only">Menu</span>
                     ☰
                 </button>
             </div>

            {/* Main Content Area */}
            <main className="flex-1 md:ml-64 p-4 md:p-8 pt-20 md:pt-8 min-h-screen">
                <div className="max-w-6xl mx-auto">
                    <Outlet />
                </div>
            </main>
        </div>
    );
}
