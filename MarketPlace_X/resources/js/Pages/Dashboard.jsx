import { Head } from '@inertiajs/react';
import Navbar from '@/Components/Navbar';

export default function Dashboard({ auth }) {
    return (
        <>
            <Head title="Dashboard" />
            <Navbar user={auth.user} />
            <div className="py-12">
                <div className="max-w-7xl mx-auto sm:px-6 lg:px-8">
                    <div className="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div className="p-6 text-gray-900">Zalogowany!</div>
                    </div>
                </div>
            </div>
        </>
    );
}
