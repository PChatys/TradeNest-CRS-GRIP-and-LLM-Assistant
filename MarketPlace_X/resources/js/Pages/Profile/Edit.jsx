import React, { useState } from "react";
import DeleteUserForm from "./Partials/DeleteUserForm";
import UpdatePasswordForm from "./Partials/UpdatePasswordForm";
import UpdateProfileInformationForm from "./Partials/UpdateProfileInformationForm";
import ShippingAddressesForm from "@/Pages/Profile/Partials/ShippingAddressesForm";
import { Head } from "@inertiajs/react";
import Toast from "@/Components/Toast";
import Navbar from "@/Components/Navbar";
import Footer from "@/Components/Footer";

export default function Edit({ auth, flash }) {
    const [toastType, setToastType] = useState(null);
    const [toastMessage, setToastMessage] = useState("");
    const triggerToast = (type, message) => {
        setToastType(null);
        setToastMessage("");

        setTimeout(() => {
            setToastType(type);
            setToastMessage(message);
        }, 100);
    };

    React.useEffect(() => {
        if (flash?.success) {
            triggerToast("success", flash.success);
        }
        if (flash?.error) {
            triggerToast("error", flash.error);
        }
    }, [flash]);

    return (
        <>
            <Head title="Profil" />
            <Navbar user={auth.user} />

            <div className="py-12">
                <div className="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
                    <div className="p-4 sm:p-8 bg-[#222831] shadow sm:rounded-lg">
                        <UpdateProfileInformationForm auth={auth} />
                    </div>

                    {/* Add the shipping addresses form */}
                    <div className="p-4 sm:p-8 bg-[#222831] shadow sm:rounded-lg">
                        <ShippingAddressesForm userId={auth.user.id} />
                    </div>

                    <div className="p-4 sm:p-8 bg-[#222831] shadow sm:rounded-lg">
                        <UpdatePasswordForm className="max-w-xl" />
                    </div>

                    <div className="p-4 sm:p-8 bg-[#222831] shadow sm:rounded-lg">
                        <DeleteUserForm className="max-w-xl" />
                    </div>
                </div>
            </div>
            <Footer />
            <Toast type={toastType} message={toastMessage} />
        </>
    );
}
