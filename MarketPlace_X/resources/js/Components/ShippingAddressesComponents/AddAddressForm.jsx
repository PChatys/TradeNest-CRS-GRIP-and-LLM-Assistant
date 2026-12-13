import React, { useState } from "react";
import axios from "axios";

export default function AddAddressForm({ onClose, userId }) {
    const [formData, setFormData] = useState({
        user_id: userId,
        name: "",
        surname: "",
        phone_number: "",
        street: "",
        house_number: "",
        apartment_number: "",
        city: "",
        zip_code: "",
        company_name: "",
        NIP: "",
    });

    const [errors, setErrors] = useState({});

    const handleChange = (e) => {
        const { name, value } = e.target;

        // Dynamic validation during input
        validateField(name, value);

        setFormData((prevData) => ({
            ...prevData,
            [name]: value,
        }));
    };

    const validateField = (name, value) => {
        let error = "";

        switch (name) {
            case "NIP":
                if (value && !/^\d{10}$/.test(value)) {
                    error = "NIP musi składać się z 10 cyfr.";
                }
                break;
            case "zip_code":
                if (value && !/^\d{2}-\d{3}$/.test(value)) {
                    error = "Kod pocztowy musi być w formacie 00-000.";
                }
                break;
            case "phone_number":
                if (value && !/^\d{9}$/.test(value)) {
                    error = "Numer telefonu musi składać się z 9 cyfr.";
                }
                break;
            default:
                break;
        }

        setErrors((prevErrors) => ({
            ...prevErrors,
            [name]: error,
        }));
    };

    const handleSubmit = async (e) => {
        e.preventDefault();

        // Perform full validation before submitting
        const validationErrors = {};
        Object.keys(formData).forEach((field) => {
            validateField(field, formData[field]);
            if (errors[field]) {
                validationErrors[field] = errors[field];
            }
        });

        if (Object.keys(validationErrors).length > 0) {
            setErrors(validationErrors);
            return;
        }

        try {
            const response = await axios.post(
                "/api/shipping_address/add",
                formData
            );
            onClose();
        } catch (error) {
            console.warn("Błąd podczas dodawania adresu:", error);
            onClose();
        }
    };

    return (
        <form onSubmit={handleSubmit} className="address-form">
            {/* Name and Surname in one row */}
            <div className="form-row">
                <div className="form-group">
                    <label htmlFor="name">Imię*:</label>
                    <input
                        type="text"
                        id="name"
                        name="name"
                        value={formData.name}
                        onChange={handleChange}
                        required
                    />
                </div>
                <div className="form-group">
                    <label htmlFor="surname">Nazwisko*:</label>
                    <input
                        type="text"
                        id="surname"
                        name="surname"
                        value={formData.surname}
                        onChange={handleChange}
                        required
                    />
                </div>
            </div>

            {/* Phone number field */}
            <div className="form-row">
                <div className="form-group">
                    <label htmlFor="phone_number">Numer telefonu*:</label>
                    <input
                        type="text"
                        id="phone_number"
                        name="phone_number"
                        value={formData.phone_number}
                        onChange={handleChange}
                        required
                    />
                    {errors.phone_number && (
                        <p className="error-message">{errors.phone_number}</p>
                    )}
                </div>
            </div>

            {/* Street, House Number, and Apartment Number */}
            <div className="form-row">
                <div className="form-group">
                    <label htmlFor="street">Ulica*:</label>
                    <input
                        type="text"
                        id="street"
                        name="street"
                        value={formData.street}
                        onChange={handleChange}
                        required
                    />
                </div>
                <div className="form-group">
                    <label htmlFor="house_number">Numer domu*:</label>
                    <input
                        type="text"
                        id="house_number"
                        name="house_number"
                        value={formData.house_number}
                        onChange={handleChange}
                        required
                    />
                </div>
                <div className="form-group">
                    <label htmlFor="apartment_number">Numer mieszkania:</label>
                    <input
                        type="text"
                        id="apartment_number"
                        name="apartment_number"
                        value={formData.apartment_number}
                        onChange={handleChange}
                    />
                </div>
            </div>

            {/* Zip Code and City */}
            <div className="form-row">
                <div className="form-group">
                    <label htmlFor="zip_code">Kod pocztowy*:</label>
                    <input
                        type="text"
                        id="zip_code"
                        name="zip_code"
                        value={formData.zip_code}
                        onChange={handleChange}
                        required
                    />
                    {errors.zip_code && (
                        <p className="error-message">{errors.zip_code}</p>
                    )}
                </div>
                <div className="form-group">
                    <label htmlFor="city">Miasto*:</label>
                    <input
                        type="text"
                        id="city"
                        name="city"
                        value={formData.city}
                        onChange={handleChange}
                        required
                    />
                </div>
            </div>

            {/* Company Name and NIP */}
            <div className="form-row">
                <div className="form-group">
                    <label htmlFor="company_name">Nazwa firmy:</label>
                    <input
                        type="text"
                        id="company_name"
                        name="company_name"
                        value={formData.company_name}
                        onChange={handleChange}
                    />
                </div>
                <div className="form-group">
                    <label htmlFor="NIP">NIP:</label>
                    <input
                        type="text"
                        id="NIP"
                        name="NIP"
                        value={formData.NIP}
                        onChange={handleChange}
                    />
                    {errors.NIP && (
                        <p className="error-message">{errors.NIP}</p>
                    )}
                </div>
            </div>

            <p>* - pola wymagane</p>

            <div className="form-actions">
                <button type="submit">Zapisz</button>
                <button type="button" onClick={onClose}>
                    Anuluj
                </button>
            </div>
        </form>
    );
}
