import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import axios from '../lib/axios';

export default function QuoteList() {
    const [quotes, setQuotes] = useState([]);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState(null);

    useEffect(() => {
        const fetchQuotes = async () => {
            try {
                const response = await axios.get('/quotes');
                setQuotes(response.data.quotes || response.data.data || []);
            } catch (err) {
                setError('Failed to load quotes. ' + (err.response?.data?.message || err.message));
                console.error(err);
            } finally {
                setLoading(false);
            }
        };

        fetchQuotes();
    }, []);

    if (loading) {
        return (
            <div className="p-4 flex justify-center items-center h-64">
                <div className="animate-spin rounded-full h-8 w-8 border-b-2 border-gray-900"></div>
            </div>
        );
    }

    if (error) {
        return <div className="p-4 text-red-500 bg-red-50 rounded-md border border-red-200">{error}</div>;
    }

    return (
        <div className="p-4 space-y-6">
            <div className="flex justify-between items-center bg-white p-6 rounded-lg shadow-sm border border-gray-100">
                <div>
                   <h1 className="text-2xl font-bold text-gray-900">Devis</h1>
                   <p className="text-gray-500 mt-1">Gérez et suivez vos devis.</p>
                </div>
                <Link
                    to="/quotes/create"
                    className="bg-black text-white px-4 py-2 rounded-md hover:bg-gray-800 transition-colors shadow-sm font-medium"
                >
                    Nouveau Devis
                </Link>
            </div>

            {quotes.length === 0 ? (
                <div className="bg-white p-12 rounded-lg shadow-sm border border-gray-100 text-center">
                    <p className="text-gray-500 mb-4 text-lg">Aucun devis trouvé.</p>
                    <Link to="/quotes/create" className="text-blue-600 hover:text-blue-800 font-medium hover:underline">
                        Créer votre premier devis
                    </Link>
                </div>
            ) : (
                <div className="bg-white shadow-sm overflow-hidden sm:rounded-lg border border-gray-100">
                    <ul role="list" className="divide-y divide-gray-200">
                        {quotes.map((quote) => (
                            <li key={quote.id}>
                                <Link to={`/quotes/${quote.id}`} className="block hover:bg-gray-50 transition-colors duration-150">
                                    <div className="px-4 py-4 sm:px-6">
                                        <div className="flex items-center justify-between">
                                            <p className="text-sm font-semibold text-blue-600 truncate">
                                                Devis N°{quote.id}
                                            </p>
                                            <div className="ml-2 flex-shrink-0 flex">
                                                <span className={`px-2 inline-flex text-xs leading-5 font-semibold rounded-full
                                                    ${quote.status === 'draft' ? 'bg-gray-100 text-gray-800' : 
                                                      quote.status === 'sent' ? 'bg-blue-100 text-blue-800' : 
                                                      quote.status === 'validated' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'}`}>
                                                    {quote.status === 'draft' ? 'Brouillon' : quote.status}
                                                </span>
                                            </div>
                                        </div>
                                        <div className="mt-2 sm:flex sm:justify-between">
                                            <div className="sm:flex">
                                                <p className="flex items-center text-sm text-gray-500">
                                                    Créé le : {new Date(quote.created_at).toLocaleDateString()}
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                </Link>
                            </li>
                        ))}
                    </ul>
                </div>
            )}
        </div>
    );
}
