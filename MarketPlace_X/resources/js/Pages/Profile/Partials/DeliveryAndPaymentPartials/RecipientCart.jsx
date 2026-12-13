import React, { useState, useEffect } from "react";
import AddressPanel from "@/Components/ShippingAddressesComponents/AddressPanel";
import Loading from "@/Components/Loading";
import axios from "axios";
import "../../../../../css/AddressPanel.css";
import "../../../../../css/ShippingAddressesForm.css";

export default function RecipientCart({
    userId,
    deliveryAddress,
    setDeliveryAddress,
}) {
    const [loading, setLoading] = useState(true);
    const [isModalOpen, setIsModalOpen] = useState(false);

    useEffect(() => {
        fetchFirstAddress();
    }, []);

    const fetchFirstAddress = async () => {
        try {
            const response = await axios.get(
                `/api/shipping_address/show_by_user_id?user_id=${userId}`
            );
            if (response.data.success && response.data.data.length > 0) {
                setDeliveryAddress(response.data.data[0]);
            } else {
                setDeliveryAddress(null);
            }
            setLoading(false);
        } catch (error) {
            console.error("Error fetching address:", error);
            setLoading(false);
        }
    };

    const handleAddAddressClick = () => {
        setIsModalOpen(true);
    };

    const closeModal = () => {
        setIsModalOpen(false);
    };

    return (
        <div className="recipient-cart">
            <h1>Dane odbiorcy przesyłki</h1>

            {loading ? (
                <Loading />
            ) : !deliveryAddress ? (
                <p>Brak zapisanego adresu dostawy.</p>
            ) : (
                <div className="shipping-address">
                    <p>
                        {deliveryAddress.name} {deliveryAddress.surname}
                    </p>
                    <p>{deliveryAddress.phone_number}</p>
                    <p>
                        {deliveryAddress.street} {deliveryAddress.house_number},{" "}
                        {deliveryAddress.apartment_number || "—"}
                    </p>
                    <p>
                        {deliveryAddress.city}, {deliveryAddress.zip_code}
                    </p>
                    {deliveryAddress.company_name && (
                        <p>Firma: {deliveryAddress.company_name}</p>
                    )}
                    {deliveryAddress.NIP && <p>NIP: {deliveryAddress.NIP}</p>}
                </div>
            )}

            <button
                className="edit-address-button"
                onClick={handleAddAddressClick}
            >
                Zmień Adres
            </button>

            {isModalOpen && (
                <AddressPanel
                    closeModal={closeModal}
                    userId={userId}
                    setDeliveryAddress={setDeliveryAddress}
                />
            )}
        </div>
    );
}
