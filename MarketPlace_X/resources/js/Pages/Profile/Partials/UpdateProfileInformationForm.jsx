import React, { useState, useEffect } from "react";
import InputLabel from "@/Components/InputLabel";
import PrimaryButton from "@/Components/PrimaryButton";
import TextInput from "@/Components/TextInput";
import Toast from "@/Components/Toast";
import Loading from "@/Components/Loading";

export default function UpdateProfileInformation({ auth }) {
    const [data, setData] = useState([]);
    const [isProcessing, setIsProcessing] = useState(true);
    const [loading, setLoading] = useState(true);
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

    useEffect(() => {
        const fetchData = async () => {
            setLoading(true);
            try {
                if (auth.user.type === 1) {
                    await fetchClient();
                } else if (auth.user.type === 2) {
                    await fetchSeller();
                } else if (auth.user.type === 4) {
                    await fetchEmployer();
                }
            } catch (error) {
                console.error("Error fetching data:", error);
            } finally {
                setLoading(false);
            }
        };

        fetchData();
    }, [auth.user.type]);

    const fetchClient = async () => {
        setIsProcessing(true);
        try {
            const response = await axios.get(
                `/api/clients/show_user_id?user_id=${auth.user.id}`
            );
            if (response.data.success) {
                setData(response.data.client.client);
            } else {
                setData([]);
            }
        } catch (error) {
            console.error("Error fetching client info:", error);
        } finally {
            setIsProcessing(false);
        }
    };

    const fetchSeller = async () => {
        setIsProcessing(true);
        try {
            const response = await axios.get(
                `/api/sellers/show_seller_by_user_id?user_id=${auth.user.id}`
            );
            if (response.data.success) {
                setData(response.data.seller.seller);
            } else {
                setData([]);
            }
        } catch (error) {
            console.error("Error fetching seller info:", error);
        } finally {
            setIsProcessing(false);
        }
    };

    const fetchEmployer = async () => {
        setIsProcessing(true);
        try {
            const response = await axios.get(
                `/api/employee/show_user_id?user_id=${auth.user.id}`
            );
            if (response.data.success) {
                setData(response.data.employee.employee);
            } else {
                setData([]);
            }
        } catch (error) {
            console.error("Error fetching employee info:", error);
        } finally {
            setIsProcessing(false);
        }
    };

    const submit = async (e) => {
        e.preventDefault();

        setIsProcessing(true);

        const payload = {
            id: auth.user.id,
            chose_account_type: auth.user.type,
            name: data.name,
            surname: data.surname,
            street: data.street,
            house_number: data.house_number,
            apartment_number: data.apartment_number,
            city: data.city,
            zip_code: data.zip_code,
            phone_number: data.phone_number,
            company_name: data.company_name,
            NIP: data.NIP,
            local_number: data.local_number,
        };

        try {
            const response = await axios.put(`/api/users/update`, payload);
            triggerToast("success", response.data.message);
        } catch (error) {
            console.error("Error updating user:", error);
            triggerToast("error", "Błąd podczas edycji uzytkowwnika");
        } finally {
            setIsProcessing(false);
        }
    };

    const handleChange = (field, value) => {
        setData((prevData) => ({
            ...prevData,
            [field]: value,
        }));
    };

    return (
        <section>
            <header>
                <h2 className="text-lg font-medium text-[#eeeeee]">
                    Informacja o Profilu
                </h2>

                <p className="mt-1 text-sm text-[#eeeeee]">
                    Zaktualizuj informacje o profilu konta.
                </p>
            </header>
            {loading == false ? (
                <form onSubmit={submit} className="mt-6 space-y-6">
                    <div className="flex flex-col gap-6 w-full sm:flex-row">
                        <div className="w-full">
                            <InputLabel htmlFor="name" value="Imię" />

                            <TextInput
                                id="name"
                                className="mt-1 block w-full"
                                value={data.name}
                                onChange={(e) =>
                                    handleChange("name", e.target.value)
                                }
                                required
                                isFocused
                                autoComplete="name"
                            />
                        </div>
                        <div className="w-full">
                            <InputLabel htmlFor="surname" value="Nazwisko" />

                            <TextInput
                                id="surname"
                                className="mt-1 block w-full"
                                value={data.surname}
                                onChange={(e) =>
                                    handleChange("surname", e.target.value)
                                }
                                required
                                isFocused
                                autoComplete="surname"
                            />
                        </div>
                    </div>
                    {auth.user.type === 1 || auth.user.type === 4 ? (
                        <div className="flex flex-col gap-6 w-full sm:flex-row">
                            <div className="w-full">
                                <InputLabel htmlFor="street" value="Ulica" />

                                <TextInput
                                    id="street"
                                    className="mt-1 block w-full"
                                    value={data.street}
                                    onChange={(e) =>
                                        handleChange("street", e.target.value)
                                    }
                                    required
                                    isFocused
                                    autoComplete="street"
                                />
                            </div>
                            <div className="w-full">
                                <InputLabel
                                    htmlFor="house_number"
                                    value="Numer domu"
                                />

                                <TextInput
                                    id="house_number"
                                    className="mt-1 block w-full"
                                    value={data.house_number}
                                    onChange={(e) =>
                                        handleChange(
                                            "house_number",
                                            e.target.value
                                        )
                                    }
                                    required
                                    isFocused
                                    autoComplete="house_number"
                                />
                            </div>
                            <div className="w-full">
                                <InputLabel
                                    htmlFor="apartment_number"
                                    value="Numer mieszkania"
                                />

                                <TextInput
                                    id="apartment_number"
                                    className="mt-1 block w-full"
                                    value={data.apartment_number}
                                    onChange={(e) =>
                                        handleChange(
                                            "apartment_number",
                                            e.target.value
                                        )
                                    }
                                    required
                                    isFocused
                                    autoComplete="apartment_number"
                                />
                            </div>
                        </div>
                    ) : null}
                    ;
                    <div className="flex flex-col gap-6 w-full sm:flex-row">
                        <div className="w-full">
                            <InputLabel htmlFor="city" value="Miasto" />
                            {auth.user.type === 2 ? (
                                <TextInput
                                    id="city"
                                    className="mt-1 block w-full"
                                    value={data.company.city}
                                    onChange={(e) =>
                                        handleChange("city", e.target.value)
                                    }
                                    required
                                    isFocused
                                    autoComplete="city"
                                />
                            ) : (
                                <TextInput
                                    id="city"
                                    className="mt-1 block w-full"
                                    value={data.city}
                                    onChange={(e) =>
                                        handleChange("city", e.target.value)
                                    }
                                    required
                                    isFocused
                                    autoComplete="city"
                                />
                            )}
                            ;
                        </div>
                        <div className="w-full">
                            <InputLabel
                                htmlFor="zip_code"
                                value="Kod pocztowy"
                            />
                            {auth.user.type === 2 ? (
                                <TextInput
                                    id="zip_code"
                                    className="mt-1 block w-full"
                                    value={data.company.zip_code}
                                    onChange={(e) =>
                                        handleChange("zip_code", e.target.value)
                                    }
                                    required
                                    isFocused
                                    autoComplete="zip_code"
                                />
                            ) : (
                                <TextInput
                                    id="zip_code"
                                    className="mt-1 block w-full"
                                    value={data.zip_code}
                                    onChange={(e) =>
                                        handleChange("zip_code", e.target.value)
                                    }
                                    required
                                    isFocused
                                    autoComplete="zip_code"
                                />
                            )}
                            ;
                        </div>
                        <div className="w-full">
                            <InputLabel
                                htmlFor="phone_number"
                                value="Telefon"
                            />

                            <input
                                className="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm mt-1 block w-full"
                                type="number"
                                id="phone_number"
                                value={data.phone_number}
                                onChange={(e) =>
                                    handleChange("phone_number", e.target.value)
                                }
                                required
                                isFocused
                                autoComplete="phone_number"
                            />
                        </div>
                    </div>
                    {auth.user.type === 2 ? (
                        <>
                            <div className="flex flex-col gap-6 w-full sm:flex-row">
                                <div className="w-full">
                                    <InputLabel
                                        htmlFor="company_name"
                                        value="Nazwa firmy"
                                    />

                                    <TextInput
                                        id="company_name"
                                        className="mt-1 block w-full"
                                        value={data.company.name}
                                        onChange={(e) =>
                                            handleChange(
                                                "company_name",
                                                e.target.value
                                            )
                                        }
                                        required
                                        isFocused
                                        autoComplete="company_name"
                                    />
                                </div>
                                <div className="w-full">
                                    <InputLabel htmlFor="NIP" value="NIP" />

                                    <TextInput
                                        id="NIP"
                                        className="mt-1 block w-full"
                                        value={data.company.NIP}
                                        onChange={(e) =>
                                            handleChange("NIP", e.target.value)
                                        }
                                        required
                                        isFocused
                                        autoComplete="NIP"
                                    />
                                </div>
                            </div>
                            <div className="flex flex-col gap-6 w-full sm:flex-row">
                                <div className="w-full">
                                    <InputLabel
                                        htmlFor="street"
                                        value="Ulica"
                                    />

                                    <TextInput
                                        id="street"
                                        className="mt-1 block w-full"
                                        value={data.company.street}
                                        onChange={(e) =>
                                            handleChange(
                                                "street",
                                                e.target.value
                                            )
                                        }
                                        required
                                        isFocused
                                        autoComplete="street"
                                    />
                                </div>
                                <div className="w-full">
                                    <InputLabel
                                        htmlFor="house_number"
                                        value="Numer Budynku"
                                    />

                                    <input
                                        type="number"
                                        id="house_number"
                                        className="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm mt-1 block w-full"
                                        value={data.company.house_number}
                                        onChange={(e) =>
                                            handleChange(
                                                "house_number",
                                                e.target.value
                                            )
                                        }
                                        required
                                        isFocused
                                        autoComplete="house_number"
                                    />
                                </div>
                                <div className="w-full">
                                    <InputLabel
                                        htmlFor="local_number"
                                        value="Numer Lokalu"
                                    />

                                    <input
                                        type="number"
                                        id="local_number"
                                        className="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm mt-1 block w-full"
                                        value={data.company.local_number}
                                        onChange={(e) =>
                                            handleChange(
                                                "local_number",
                                                e.target.value
                                            )
                                        }
                                        required
                                        isFocused
                                        autoComplete="local_number"
                                    />
                                </div>
                            </div>
                        </>
                    ) : null}
                    ;
                    <div className="flex items-center gap-4">
                        <PrimaryButton disabled={isProcessing}>
                            Zapisz
                        </PrimaryButton>
                    </div>
                </form>
            ) : (
                <Loading />
            )}
            <Toast type={toastType} message={toastMessage} />
        </section>
    );
}
