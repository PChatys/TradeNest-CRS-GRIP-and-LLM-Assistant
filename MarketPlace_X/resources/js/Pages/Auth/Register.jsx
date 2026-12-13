import React from "react";
import { useEffect, useState } from "react";
import GuestLayout from "@/Layouts/GuestLayout";
import InputError from "@/Components/InputError";
import InputLabel from "@/Components/InputLabel";
import PrimaryButton from "@/Components/PrimaryButton";
import TextInput from "@/Components/TextInput";
import { Head, Link, useForm } from "@inertiajs/react";

export default function Register() {
    const { data, setData, post, processing, errors, reset } = useForm({
        name: "",
        surname: "",
        email: "",
        phone_number: "",
        country_code: "",
        password: "",
        password_confirmation: "",
        user_type: "clients",
        NIP: "",
        company_country: "Poland",
        company_name: "",
        zip_code: "",
        city: "",
        street: "",
    });

    const [countryCodes, setCountryCodes] = useState([]);

    const handlePhoneNumberChange = (e) => {
        let value = e.target.value.replace(/[^0-9]/g, "");
        if (value.length > 11) {
            value = value.slice(0, 11);
        }
        setData("phone_number", value);
    };

    const handleNIPNumberChange = (e) => {
        let value = e.target.value.replace(/[^0-9]/g, "");
        if (value.length > 12) {
            value = value.slice(0, 12);
        }
        setData("NIP", value);
    };

    const handleNumberZipCodeChange = (e) => {
        let value = e.target.value.replace(/[^0-9-]/g, "");
        if (value.length > 6) {
            value = value.slice(0, 6);
        }
        if (value.length > 2 && value[2] !== "-") {
            value = value.slice(0, 2) + "-" + value.slice(2);
        }
        if ((value.match(/-/g) || []).length > 1) {
            value = value.replace(/-/g, "").slice(0, 5);
            value = value.slice(0, 2) + "-" + value.slice(2);
        }
        setData("zip_code", value);
    };

    // Fetch country codes
    useEffect(() => {
        fetch("https://restcountries.com/v3.1/all")
            .then((response) => response.json())
            .then((countries) => {
                const codes = countries
                    .map((country) => ({
                        name: country.cca2,
                        name_full: country.name.common,
                        code:
                            country.idd.root +
                            (country.idd.suffixes
                                ? country.idd.suffixes[0]
                                : ""),
                    }))
                    .filter((c) => c.code);

                setCountryCodes(codes);
                setData("country_code", "+48"); // Default to PL code
            })
            .catch((error) =>
                console.error("Error fetching country codes:", error)
            );

        return () => {
            reset("password", "password_confirmation");
        };
    }, []);

    const submit = (e) => {
        e.preventDefault();
        post(route("register"));
    };

    return (
        <GuestLayout>
            <Head title="Rejestracja" />

            <form onSubmit={submit}>
                <div className="mt-4">
                    <InputLabel value="Wybierz typ użytkownika *" />
                    <div className="flex items-center mt-2 space-x-4 text-[#eeeeee]">
                        <div className="flex items-center">
                            <input
                                type="radio"
                                id="clients"
                                name="user_type"
                                value="clients"
                                checked={data.user_type === "clients"}
                                onChange={(e) =>
                                    setData("user_type", e.target.value)
                                }
                                className="mr-2"
                            />
                            <label htmlFor="clients">Klient</label>
                        </div>
                        <div className="flex items-center">
                            <input
                                type="radio"
                                id="sellers"
                                name="user_type"
                                value="sellers"
                                checked={data.user_type === "sellers"}
                                onChange={(e) =>
                                    setData("user_type", e.target.value)
                                }
                                className="mr-2"
                            />
                            <label htmlFor="sellers">Sprzedawca</label>
                        </div>
                    </div>
                </div>
                <InputError message={errors.user_type} className="mt-2" />

                <div className="mt-4">
                    <InputLabel
                        htmlFor="name"
                        value={
                            <>
                                <span className="text-red-600">*</span> Imię
                            </>
                        }
                    />
                    <TextInput
                        id="name"
                        name="name"
                        maxLength={20}
                        value={data.name}
                        className="mt-1 block w-full"
                        autoComplete="name"
                        isFocused={true}
                        onChange={(e) => setData("name", e.target.value.trim())}
                        required
                    />
                    <InputError message={errors.name} className="mt-2" />
                </div>
                <div className="mt-4">
                    <InputLabel
                        htmlFor="surname"
                        value={
                            <>
                                <span className="text-red-600">*</span> Nazwisko
                            </>
                        }
                    />
                    <TextInput
                        id="surname"
                        name="surname"
                        maxLength={50}
                        value={data.surname}
                        className="mt-1 block w-full"
                        autoComplete="surname"
                        onChange={(e) =>
                            setData("surname", e.target.value.trim())
                        }
                        required
                    />
                    <InputError message={errors.surname} className="mt-2" />
                </div>
                <div className="mt-4">
                    <InputLabel
                        htmlFor="email"
                        value={
                            <>
                                <span className="text-red-600">*</span> Email
                            </>
                        }
                    />
                    <TextInput
                        id="email"
                        type="email"
                        name="email"
                        value={data.email}
                        className="mt-1 block w-full"
                        autoComplete="username"
                        onChange={(e) => setData("email", e.target.value)}
                        required
                    />
                    <InputError message={errors.email} className="mt-2" />
                </div>

                <div className="mt-4">
                    <InputLabel
                        htmlFor="phone_number"
                        value={
                            <>
                                <span className="text-red-600">*</span> Telefon
                            </>
                        }
                    />
                    <div className="flex space-x-2 items-center">
                        <select
                            name="country_code"
                            value={data.country_code}
                            onChange={(e) =>
                                setData("country_code", e.target.value)
                            }
                            className="border-gray-300 rounded-md h-10"
                            required
                        >
                            {countryCodes.length > 0 ? (
                                countryCodes
                                    .sort((a, b) =>
                                        a.name.localeCompare(b.name)
                                    )
                                    .map((country) => (
                                        <option
                                            key={country.code}
                                            value={country.code}
                                        >
                                            {country.name} ({country.code})
                                        </option>
                                    ))
                            ) : (
                                <option>Ładowanie...</option>
                            )}
                        </select>

                        <TextInput
                            id="phone_number"
                            name="phone_number"
                            maxLength={9}
                            value={data.phone_number}
                            className="block w-full h-10"
                            autoComplete="phone_number"
                            onChange={handlePhoneNumberChange}
                            required
                            type="text"
                        />
                    </div>
                    <InputError
                        message={errors.phone_number}
                        className="mt-2"
                    />
                </div>

                <div className="mt-4">
                    <InputLabel
                        htmlFor="password"
                        value={
                            <>
                                <span className="text-red-600">*</span> Hasło
                            </>
                        }
                    />
                    <TextInput
                        id="password"
                        type="password"
                        name="password"
                        value={data.password}
                        className="mt-1 block w-full"
                        autoComplete="new-password"
                        onChange={(e) => setData("password", e.target.value)}
                        required
                    />
                    <InputError message={errors.password} className="mt-2" />
                </div>

                <div className="mt-4">
                    <InputLabel
                        htmlFor="password_confirmation"
                        value={
                            <>
                                <span className="text-red-600">*</span>{" "}
                                Potwierdź hasło
                            </>
                        }
                    />
                    <TextInput
                        id="password_confirmation"
                        type="password"
                        name="password_confirmation"
                        value={data.password_confirmation}
                        className="mt-1 block w-full"
                        autoComplete="new-password"
                        onChange={(e) =>
                            setData("password_confirmation", e.target.value)
                        }
                        required
                    />
                    <InputError
                        message={errors.password_confirmation}
                        className="mt-2"
                    />
                </div>

                {data.user_type === "sellers" && (
                    <>
                        <div className="mt-4">
                            <InputLabel
                                htmlFor="company_country"
                                value={
                                    <>
                                        <span className="text-red-600">*</span>{" "}
                                        Kraj
                                    </>
                                }
                            />
                            <select
                                name="company_country"
                                value={data.company_country}
                                onChange={(e) =>
                                    setData("company_country", e.target.value)
                                }
                                className="border-gray-300 rounded-md h-10 w-full"
                                required
                            >
                                {countryCodes.length > 0 ? (
                                    countryCodes
                                        .sort((a, b) =>
                                            a.name_full.localeCompare(
                                                b.name_full
                                            )
                                        )
                                        .map((country) => (
                                            <option
                                                key={country.code}
                                                value={country.name_full}
                                            >
                                                {country.name_full}
                                            </option>
                                        ))
                                ) : (
                                    <option>Ładowanie...</option>
                                )}
                            </select>
                            <InputError
                                message={errors.company_country}
                                className="mt-2"
                            />
                        </div>

                        <div className="mt-4">
                            <InputLabel
                                htmlFor="NIP"
                                value={
                                    <>
                                        <span className="text-red-600">*</span>{" "}
                                        Numer Identyfikacji Podatkowej
                                    </>
                                }
                            />
                            <TextInput
                                id="NIP"
                                name="NIP"
                                value={data.NIP}
                                className="mt-1 block w-full"
                                autoComplete="NIP"
                                onChange={handleNIPNumberChange}
                                required
                            />
                            <InputError message={errors.NIP} className="mt-2" />
                        </div>

                        <div className="mt-4">
                            <InputLabel
                                htmlFor="company_name"
                                value={
                                    <>
                                        <span className="text-red-600">*</span>{" "}
                                        Pełna nazwa firmy
                                    </>
                                }
                            />
                            <TextInput
                                id="company_name"
                                name="company_name"
                                maxLength={50}
                                value={data.company_name}
                                className="mt-1 block w-full"
                                autoComplete="company_name"
                                onChange={(e) =>
                                    setData("company_name", e.target.value)
                                }
                                required
                            />
                            <InputError
                                message={errors.company_name}
                                className="mt-2"
                            />
                        </div>

                        <div className="mt-4">
                            <InputLabel
                                htmlFor="street"
                                value={
                                    <>
                                        <span className="text-red-600">*</span>{" "}
                                        Ulica
                                    </>
                                }
                            />
                            <TextInput
                                id="street"
                                name="street"
                                maxLength={50}
                                value={data.street}
                                className="mt-1 block w-full"
                                autoComplete="street"
                                onChange={(e) =>
                                    setData("street", e.target.value)
                                }
                                required
                            />
                            <InputError
                                message={errors.street}
                                className="mt-2"
                            />
                        </div>

                        <div className="mt-4">
                            <div className="flex space-x-2 items-center">
                                <div>
                                    <InputLabel
                                        htmlFor="house_number"
                                        value={
                                            <>
                                                <span className="text-red-600">
                                                    *
                                                </span>{" "}
                                                Numer budynku
                                            </>
                                        }
                                    />
                                    <TextInput
                                        id="house_number"
                                        name="house_number"
                                        maxLength={15}
                                        value={data.house_number}
                                        className="block w-full h-10"
                                        autoComplete="house_number"
                                        onChange={(e) =>
                                            setData(
                                                "house_number",
                                                e.target.value
                                            )
                                        }
                                        required
                                    />
                                </div>
                                <div>
                                    <InputLabel
                                        htmlFor="local_number"
                                        value={<>Numer lokalu</>}
                                    />
                                    <TextInput
                                        id="local_number"
                                        name="local_number"
                                        maxLength={15}
                                        value={data.local_number}
                                        className="block w-full h-10"
                                        autoComplete="local_number"
                                        onChange={(e) =>
                                            setData(
                                                "local_number",
                                                e.target.value
                                            )
                                        }
                                    />
                                </div>
                            </div>
                        </div>

                        <div className="mt-4">
                            <div className="flex space-x-2 items-center">
                                <div>
                                    <InputLabel
                                        htmlFor="city"
                                        value={
                                            <>
                                                <span className="text-red-600">
                                                    *
                                                </span>{" "}
                                                Miasto
                                            </>
                                        }
                                    />
                                    <TextInput
                                        id="city"
                                        name="city"
                                        maxLength={50}
                                        value={data.city}
                                        className="block w-full h-10"
                                        autoComplete="city"
                                        onChange={(e) =>
                                            setData("city", e.target.value)
                                        }
                                        required
                                    />
                                </div>
                                <div>
                                    <InputLabel
                                        htmlFor="zip_code"
                                        value={
                                            <>
                                                <span className="text-red-600">
                                                    *
                                                </span>{" "}
                                                Kod pocztowy
                                            </>
                                        }
                                    />
                                    <TextInput
                                        id="zip_code"
                                        name="zip_code"
                                        value={data.zip_code}
                                        className="block w-full h-10"
                                        autoComplete="zip_code"
                                        onChange={handleNumberZipCodeChange}
                                        required
                                    />
                                </div>
                            </div>
                        </div>
                    </>
                )}

                <p className="mt-4 text-sm text-gray-500">
                    Pola oznaczone <span className="text-red-600">*</span> są
                    obowiązkowe.
                </p>
                <div className="flex items-center justify-end mt-4">
                    {/* <Link
                        href={route("login")}
                        className="underline text-sm text-[#eeeeee] hover:text-[#eeeeee]-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500"
                    >
                        Jesteś zalogowany?
                    </Link> */}

                    <PrimaryButton className="ms-4" disabled={processing}>
                        Zarejestruj
                    </PrimaryButton>
                </div>
            </form>
        </GuestLayout>
    );
}
