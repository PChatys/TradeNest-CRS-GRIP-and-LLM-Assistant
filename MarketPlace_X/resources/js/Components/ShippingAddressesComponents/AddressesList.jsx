import React, { useState, useEffect } from "react";
import axios from "axios";
import Loading from "@/Components/Loading";

export default function AddressesList({
    userId,
    onEditAddress,
    setDeliveryAddress, // Poprawiona nazwa funkcji
    setAddressCount,
}) {
    const [loading, setLoading] = useState(true);
    const [addresses, setAddresses] = useState([]);
    const [selectedAddressId, setSelectedAddressId] = useState(null);

    useEffect(() => {
        fetchAddresses();
    }, []);

    const fetchAddresses = async () => {
        try {
            const response = await axios.get(
                `/api/shipping_address/show_by_user_id?user_id=${userId}`
            );
            if (response.data.success) {
                setAddresses(response.data.data);
                setAddressCount(response.data.data.length);
                if (response.data.data.length > 0) {
                    setSelectedAddressId(
                        response.data.data[0].shipping_address_id
                    );
                    setDeliveryAddress(response.data.data[0]); // Ustaw pierwszy adres jako domyślny
                }
            } else {
                setAddresses([]);
                setAddressCount(0);
            }
            setLoading(false);
        } catch (error) {
            console.error("Error fetching addresses:", error);
            setLoading(false);
        }
    };

    const handleDeleteAddressClick = async (addressId) => {
        const confirmed = window.confirm(
            "Czy na pewno chcesz usunąć ten adres?"
        );
        if (confirmed) {
            try {
                const response = await axios.delete(
                    "/api/shipping_address/delete",
                    {
                        data: { shipping_address_id: addressId },
                    }
                );

                if (response.data.success) {
                    setAddresses((prevAddresses) => {
                        const updatedAddresses = prevAddresses.filter(
                            (address) =>
                                address.shipping_address_id !== addressId
                        );
                        setAddressCount(updatedAddresses.length);
                        if (updatedAddresses.length > 0) {
                            const newDefaultAddress = updatedAddresses[0];
                            setSelectedAddressId(
                                newDefaultAddress.shipping_address_id
                            );
                            setDeliveryAddress(newDefaultAddress); // Ustaw nowy domyślny adres
                        } else {
                            setSelectedAddressId(null);
                            setDeliveryAddress(null);
                        }
                        return updatedAddresses;
                    });
                } else {
                    alert(response.data.message);
                }
            } catch (error) {
                alert("Wystąpił błąd przy usuwaniu adresu.");
            }
        }
    };

    const handleSelectAddressClick = (address) => {
        setSelectedAddressId(address.shipping_address_id); // Ustaw zaznaczony adres
        setDeliveryAddress(address); // Aktualizuj adres w RecipientCart
    };

    return (
        <div className="addresses-list">
            {loading ? (
                <Loading />
            ) : addresses.length === 0 ? (
                <p>Brak adresów dostawy</p>
            ) : (
                addresses.map((address) => (
                    <div
                        key={address.shipping_address_id}
                        className={`address-card ${
                            selectedAddressId === address.shipping_address_id
                                ? "selected"
                                : ""
                        }`}
                        onClick={() => handleSelectAddressClick(address)}
                        style={{ cursor: "pointer" }}
                    >
                        <div className="address-info">
                            <p>
                                {address.name} {address.surname}
                            </p>
                            <p>{address.phone_number}</p>
                            <p>
                                {address.street} {address.house_number},{" "}
                                {address.apartment_number || "—"}
                            </p>
                            <p>
                                {address.city}, {address.zip_code}
                            </p>
                            {address.company_name && (
                                <p>Firma: {address.company_name}</p>
                            )}
                            {address.NIP && <p>NIP: {address.NIP}</p>}
                        </div>
                        <div className="address-buttons">
                            <button
                                className="address-buttons-delete"
                                onClick={(e) => {
                                    e.stopPropagation();
                                    handleDeleteAddressClick(
                                        address.shipping_address_id
                                    );
                                }}
                            >
                                Usuń
                            </button>
                            <button
                                className="address-buttons-edit"
                                onClick={(e) => {
                                    e.stopPropagation();
                                    onEditAddress(address);
                                }}
                            >
                                Edytuj
                            </button>
                        </div>
                    </div>
                ))
            )}
        </div>
    );
}
