import React, { useState, useEffect } from 'react';
import axios from '../lib/axios';
import { Link } from 'react-router-dom';

export default function SupplierList() {
    const [suppliers, setSuppliers] = useState([]);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState(null);

    useEffect(() => {
        const fetchSuppliers = async () => {
            try {
                const response = await axios.get('/suppliers');
                const data = response.data.data || response.data;
                setSuppliers(Array.isArray(data) ? data : []);
            } catch (err) {
                console.error("Error fetching suppliers:", err);
                setError('Impossible de charger les fournisseurs.');
            } finally {
                setLoading(false);
            }
        };
        fetchSuppliers();
    }, []);

    const handleDelete = async (id) => {
        if (!window.confirm("Êtes-vous sûr de vouloir supprimer ce fournisseur ?")) return;
        
        try {
            await axios.delete(`/suppliers/${id}`);
            setSuppliers(suppliers.filter(s => s.id !== id));
        } catch (err) {
            console.error("Error deleting supplier:", err);
            alert("Impossible de supprimer ce fournisseur. Il est peut-être lié à des matières.");
        }
    };

    if (loading) return <div className="p-8 text-center">Chargement des fournisseurs...</div>;

    return (
        <div className="p-4 space-y-6">
            <div className="flex justify-between items-center bg-white p-6 rounded-lg shadow-sm border border-gray-100">
                <div>
                   <h1 className="text-2xl font-bold text-gray-900">Fournisseurs</h1>
                   <p className="text-gray-500 mt-1">Gestion de vos partenaires et fournisseurs</p>
                </div>
                <Link to="/suppliers/create" className="bg-brand-600 text-white px-4 py-2 rounded-md hover:bg-brand-700 transition-colors shadow-sm font-medium">
                    + Nouveau Fournisseur
                </Link>
            </div>

            {error && <div className="bg-red-50 text-red-700 p-4 rounded-md border border-red-200">{error}</div>}

            {suppliers.length === 0 ? (
                <div className="bg-white p-12 rounded-lg shadow-sm border border-gray-100 text-center">
                    <p className="text-gray-500 mb-4 text-lg">Aucun fournisseur trouvé.</p>
                </div>
            ) : (
                <div className="bg-white shadow-sm overflow-hidden sm:rounded-lg border border-gray-100">
                    <table className="min-w-full divide-y divide-gray-200">
                        <thead className="bg-gray-50">
                            <tr>
                                <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">ID</th>
                                <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nom</th>
                                <th className="relative px-6 py-3"><span className="sr-only">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody className="bg-white divide-y divide-gray-200">
                            {suppliers.map((item) => (
                                <tr key={item.id} className="hover:bg-gray-50 transition-colors">
                                    <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">#{item.id}</td>
                                    <td className="px-6 py-4 whitespace-nowrap font-medium text-gray-900">{item.name}</td>
                                    <td className="px-6 py-4 whitespace-nowrap text-right text-sm font-medium space-x-3">
                                        <Link to={`/suppliers/${item.id}/edit`} className="text-blue-600 hover:text-blue-900">Modifier</Link>
                                        <button onClick={() => handleDelete(item.id)} className="text-red-600 hover:text-red-900">Supprimer</button>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}
        </div>
    );
}
