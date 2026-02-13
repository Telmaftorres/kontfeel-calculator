import axios from '../lib/axios';

const CalculatorService = {
  // Quotes
  getDrafts: () => axios.get('/quotes'),
  createQuote: () => axios.post('/quotes'),
  getQuote: (id) => axios.get(`/quotes/${id}`),
  deleteQuote: (id) => axios.delete(`/quotes/${id}`),
  updateQuote: (id, data) => axios.put(`/quotes/${id}`, data),

  // Items
  addItem: (quoteId, data) => axios.post(`/quotes/${quoteId}/items`, data),
  removeItem: (quoteId, itemId) => axios.delete(`/quotes/${quoteId}/items/${itemId}`),

  // Steps
  savePlatesScale: (quoteId, itemId, data) => axios.post(`/quotes/${quoteId}/plates`, { item_id: itemId, plates_data: data }),
  savePrinting: (quoteId, itemId, data) => axios.post(`/quotes/${quoteId}/printing`, { item_id: itemId, print_data: data }),
  saveCutting: (quoteId, itemId, data) => axios.post(`/quotes/${quoteId}/cutting`, { item_id: itemId, cutting_data: data }),
  saveFinishing: (quoteId, data) => axios.post(`/quotes/${quoteId}/finishing`, data), // { labor_data, packaging_data, consumables_data }

  // Products
  getCategories: () => axios.get('/categories'),
  getProducts: (categoryId) => axios.get('/product-templates', { params: { category_id: categoryId, selectable_only: 1 } }),
  
  getProduct: (id) => axios.get(`/product-templates/${id}`),
};

export default CalculatorService;
