import { createBrowserRouter } from 'react-router-dom';
import MainLayout from './components/layouts/MainLayout';
import QuoteList from './pages/QuoteList';
import QuoteCreate from './pages/QuoteCreate';
import QuoteDetails from './pages/QuoteDetails';
import ProductList from './pages/ProductList';
import ProductShow from './pages/ProductShow';
import ProductCreate from './pages/ProductCreate';
import ProductEdit from './pages/ProductEdit';
import MaterialList from './pages/MaterialList';
import MaterialCreate from './pages/MaterialCreate';
import MaterialEdit from './pages/MaterialEdit';
import CategoryList from './pages/CategoryList';
import CategoryCreate from './pages/CategoryCreate';
import CategoryEdit from './pages/CategoryEdit';
import SupplierList from './pages/SupplierList';
import SupplierCreate from './pages/SupplierCreate';
import SupplierEdit from './pages/SupplierEdit';
import AccessoryList from './pages/AccessoryList';
import AccessoryCreate from './pages/AccessoryCreate';
import AccessoryEdit from './pages/AccessoryEdit';
import ConsumableList from './pages/ConsumableList';
import ConsumableCreate from './pages/ConsumableCreate';
import ConsumableEdit from './pages/ConsumableEdit';
import OptionList from './pages/OptionList';
import OptionCreate from './pages/OptionCreate';
import OptionEdit from './pages/OptionEdit';
import PrintingList from './pages/PrintingList';
import PrintingCreate from './pages/PrintingCreate';
import PrintingEdit from './pages/PrintingEdit';
import TransportList from './pages/TransportList';
import TransportCreate from './pages/TransportCreate';
import TransportEdit from './pages/TransportEdit';
import Dashboard from './pages/Dashboard';

const router = createBrowserRouter([
    {
        path: '/',
        element: <MainLayout />,
        children: [
            {
                index: true,
                element: <Dashboard />,
            },
            {
                path: 'quotes',
                element: <QuoteList />,
            },
            {
                path: 'quotes/create',
                element: <QuoteCreate />,
            },
            {
                path: 'quotes/:id',
                element: <QuoteDetails />,
            },
            { path: 'products', element: <ProductList /> },
            { path: 'products/create', element: <ProductCreate /> },
            { path: 'products/:id', element: <ProductShow /> }, // Details view
            { path: 'products/:id/edit', element: <ProductEdit /> },
            { path: 'categories', element: <CategoryList /> },
            { path: 'categories/create', element: <CategoryCreate /> },
            { path: 'categories/:id/edit', element: <CategoryEdit /> },
            { path: 'suppliers', element: <SupplierList /> },
            { path: 'suppliers/create', element: <SupplierCreate /> },
            { path: 'suppliers/:id/edit', element: <SupplierEdit /> },
            { path: 'accessories', element: <AccessoryList /> },
            { path: 'accessories/create', element: <AccessoryCreate /> },
            { path: 'accessories/:id/edit', element: <AccessoryEdit /> },
            { path: 'consumables', element: <ConsumableList /> },
            { path: 'consumables/create', element: <ConsumableCreate /> },
            { path: 'consumables/:id/edit', element: <ConsumableEdit /> },

            { path: 'printing', element: <PrintingList /> },
            { path: 'printing/create', element: <PrintingCreate /> },
            { path: 'printing/:id/edit', element: <PrintingEdit /> },
            { path: 'transport', element: <TransportList /> },
            { path: 'transport/create', element: <TransportCreate /> },
            { path: 'transport/:id/edit', element: <TransportEdit /> },
            { path: 'materials', element: <MaterialList /> },
            { path: 'materials/create', element: <MaterialCreate /> },
            { path: 'materials/:id/edit', element: <MaterialEdit /> },
            { path: 'transport', element: <TransportList /> },
            { path: 'printing', element: <PrintingList /> },
        ],
    },
]);

export default router;
