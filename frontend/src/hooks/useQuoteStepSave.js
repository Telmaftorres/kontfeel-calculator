import { useState } from 'react';
import toast from 'react-hot-toast';
import axios from '../lib/axios';

/**
 * Custom hook to handle saving quote steps with consistent error handling and notifications.
 * @param {string} quoteId 
 * @param {Function} onUpdate 
 * @returns {Object} { loading, saveData }
 */
export function useQuoteStepSave(quoteId, onUpdate) {
    const [loading, setLoading] = useState(false);

    /**
     * @param {string} endpoint - Relative path (e.g., '/plates')
     * @param {Object} payload 
     * @param {string} successMessage 
     */
    const saveData = async (endpoint, payload, successMessage = "Enregistré !") => {
        setLoading(true);
        try {
            await axios.post(`/quotes/${quoteId}${endpoint}`, payload);
            if (onUpdate) onUpdate();
            toast.success(successMessage);
            return true;
        } catch (err) {
            console.error(err);
            const msg = err.response?.data?.message || "Erreur lors de l'enregistrement.";
            toast.error(msg);
            return false;
        } finally {
            setLoading(false);
        }
    };

    return { loading, saveData };
}
