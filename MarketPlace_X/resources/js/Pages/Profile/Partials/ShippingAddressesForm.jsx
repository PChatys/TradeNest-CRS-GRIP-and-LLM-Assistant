import React, { useState, useEffect } from "react";
import "../../../../css/ShippingAddressesForm.css";
import AddressPanel from "../../../Components/ShippingAddressesComponents/AddressPanel";
import AddressesList from "../../../Components/ShippingAddressesComponents/AddressesList";

export default function ShippingAddressesForm({ userId }) {
    const [isModalOpen, setIsModalOpen] = useState(false);
    const [addresses, setAddresses] = useState([]);
    const [loading, setLoading] = useState(true);

    const handleAddAddressClick = () => {
        setIsModalOpen(true); // Show the modal when button is clicked
    };

    const closeModal = () => {
        setIsModalOpen(false); // Close the modal when done
    };

    // Fetch addresses function (to be passed down to AddressPanel)
    const fetchAddresses = async () => {
        setLoading(true);
        try {
            const response = await axios.get(
                `/api/shipping_address/show_by_user_id?user_id=${userId}`
            );
            if (response.data.success) {
                setAddresses(response.data.data);
            } else {
                setAddresses([]);
            }
        } catch (error) {
            console.error("Error fetching addresses:", error);
        } finally {
            setLoading(false);
        }
    };

    useEffect(() => {
        fetchAddresses();
    }, []);

    return (
        <div className="addresses-container">
            <h2 className="addresses-title">Adresy wysyłki</h2>

            <AddressesList
                addresses={addresses}
                loading={loading}
                fetchAddresses={fetchAddresses}
                userId={userId}
            />

            <button
                className="edit-address-button"
                onClick={handleAddAddressClick}
            >
                Edytuj Adresy
            </button>

            {/* Render the modal when the state is true */}
            {isModalOpen && (
                <AddressPanel
                    closeModal={closeModal}
                    userId={userId}
                    fetchAddresses={fetchAddresses}
                />
            )}
        </div>
    );
}
