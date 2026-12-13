import React, { useEffect, useState } from "react";
import axios from "axios";
import Loading from "@/Components/Loading";
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome";
import { faFilter } from "@fortawesome/free-solid-svg-icons";

export default function ClientList() {
    const [users, setUsers] = useState([]);
    const [loading, setLoading] = useState(true);
    const [sortConfig, setSortConfig] = useState({ key: "", direction: "asc" });
    const [filters, setFilters] = useState({
        name: "",
        surname: "",
        phone_number: "",
        street: "",
        house_number: "",
        apartment_number: "",
        city: "",
        zip_code: "",
    });
    const [nameInputVisible, setNameInputVisible] = useState(false);
    const [surnameInputVisible, setSurnameInputVisible] = useState(false);
    const [phoneNumberInputVisible, setPhoneNumberInputVisible] =
        useState(false);
    const [streetInputVisible, setStreetInputVisible] = useState(false);
    const [houseNumberInputVisible, setHouseNumberInputVisible] =
        useState(false);
    const [apartmentNumberInputVisible, setApartmentNumberInputVisible] =
        useState(false);
    const [cityInputVisible, setCityInputVisible] = useState(false);
    const [zipCodeInputVisible, setZipCodeInputVisible] = useState(false);

    useEffect(() => {
        const fetchUsers = async () => {
            try {
                const response = await axios.get("api/clients/list");
                setUsers(response.data.data);
            } catch (error) {
                console.error("Error fetching sellers:", error);
            } finally {
                setLoading(false);
            }
        };
        fetchUsers();
    }, []);

    if (loading) return <Loading />;

    const handleFilterChange = (column, value) => {
        setFilters((prevFilters) => {
            return { ...prevFilters, [column]: value };
        });
    };

    const handleNameFilterChange = (e) => {
        handleFilterChange("name", e.target.value);
    };
    const handleSurnameFilterChange = (e) => {
        handleFilterChange("surname", e.target.value);
    };
    const handlePhoneNumberFilterChange = (e) => {
        handleFilterChange("phone_number", e.target.value);
    };
    const handleStreetFilterChange = (e) => {
        handleFilterChange("street", e.target.value);
    };
    const handleHouseNumberFilterChange = (e) => {
        handleFilterChange("house_number", e.target.value);
    };
    const handleApartmentNumberFilterChange = (e) => {
        handleFilterChange("apartment_number", e.target.value);
    };
    const handleCityFilterChange = (e) => {
        handleFilterChange("city", e.target.value);
    };
    const handleZipCodeFilterChange = (e) => {
        handleFilterChange("zip_code", e.target.value);
    };

    const toggleInputVisibility = (field) => {
        switch (field) {
            case "name":
                setNameInputVisible(!nameInputVisible);
                break;
            case "surname":
                setSurnameInputVisible(!surnameInputVisible);
                break;
            case "phone_number":
                setPhoneNumberInputVisible(!phoneNumberInputVisible);
                break;
            case "street":
                setStreetInputVisible(!streetInputVisible);
                break;
            case "house_number":
                setHouseNumberInputVisible(!houseNumberInputVisible);
                break;
            case "apartment_number":
                setApartmentNumberInputVisible(!apartmentNumberInputVisible);
                break;
            case "city":
                setCityInputVisible(!cityInputVisible);
                break;
            case "zip_code":
                setZipCodeInputVisible(!zipCodeInputVisible);
                break;
            default:
                break;
        }
    };

    const filteredUsers = users.filter((user) => {
        return (
            (filters.name === "" ||
                (user.name &&
                    user.name
                        .toLowerCase()
                        .includes(filters.name.toLowerCase()))) &&
            (filters.surname === "" ||
                (user.surname &&
                    user.surname
                        .toLowerCase()
                        .includes(filters.surname.toLowerCase()))) &&
            (filters.phone_number === "" ||
                (user.phone_number &&
                    user.phone_number.includes(filters.phone_number))) &&
            (filters.street === "" ||
                (user.street &&
                    user.street
                        .toLowerCase()
                        .includes(filters.street.toLowerCase()))) &&
            (filters.house_number === "" ||
                (user.house_number &&
                    user.house_number.includes(filters.house_number))) &&
            (filters.apartment_number === "" ||
                (user.apartment_number &&
                    user.apartment_number.includes(
                        filters.apartment_number
                    ))) &&
            (filters.city === "" ||
                (user.city &&
                    user.city
                        .toLowerCase()
                        .includes(filters.city.toLowerCase()))) &&
            (filters.zip_code === "" ||
                (user.zip_code && user.zip_code.includes(filters.zip_code)))
        );
    });

    const sortedUsers = [...filteredUsers].sort((a, b) => {
        if (sortConfig.key) {
            const aValue = a[sortConfig.key];
            const bValue = b[sortConfig.key];
            if (aValue < bValue) return sortConfig.direction === "asc" ? -1 : 1;
            if (aValue > bValue) return sortConfig.direction === "asc" ? 1 : -1;
        }
        return 0;
    });

    return (
        <>
            <h2>Lista Klientów</h2>
            <table className="mainTable">
                <thead>
                    <tr>
                        <th>Id klienta</th>
                        <th>Id uży.</th>
                        <th onClick={() => toggleInputVisibility("name")}>
                            Imię
                            {filters.name && (
                                <FontAwesomeIcon
                                    icon={faFilter}
                                    style={{
                                        marginLeft: "8px",
                                        color: "#ccc",
                                        cursor: "pointer",
                                    }}
                                />
                            )}
                            {nameInputVisible && (
                                <div className="dropdown-overlay">
                                    <input
                                        type="text"
                                        value={filters.name}
                                        onChange={handleNameFilterChange}
                                        placeholder="Wpisz imię..."
                                        autoFocus
                                        onBlur={() =>
                                            toggleInputVisibility("name")
                                        }
                                    />
                                </div>
                            )}
                        </th>
                        <th onClick={() => toggleInputVisibility("surname")}>
                            Nazwisko
                            {filters.surname && (
                                <FontAwesomeIcon
                                    icon={faFilter}
                                    style={{
                                        marginLeft: "8px",
                                        color: "#ccc",
                                        cursor: "pointer",
                                    }}
                                />
                            )}
                            {surnameInputVisible && (
                                <div className="dropdown-overlay">
                                    <input
                                        type="text"
                                        value={filters.surname}
                                        onChange={handleSurnameFilterChange}
                                        placeholder="Wpisz Nazwisko..."
                                        autoFocus
                                        onBlur={() =>
                                            toggleInputVisibility("surname")
                                        }
                                    />
                                </div>
                            )}
                        </th>
                        <th
                            onClick={() =>
                                toggleInputVisibility("phone_number")
                            }
                        >
                            Telefon
                            {filters.phone_number && (
                                <FontAwesomeIcon
                                    icon={faFilter}
                                    style={{
                                        marginLeft: "8px",
                                        color: "#ccc",
                                        cursor: "pointer",
                                    }}
                                />
                            )}
                            {phoneNumberInputVisible && (
                                <div className="dropdown-overlay">
                                    <input
                                        type="text"
                                        value={filters.phone_number}
                                        onChange={handlePhoneNumberFilterChange}
                                        placeholder="Wpisz numer tel..."
                                        autoFocus
                                        onBlur={() =>
                                            toggleInputVisibility(
                                                "phone_number"
                                            )
                                        }
                                    />
                                </div>
                            )}
                        </th>
                        <th onClick={() => toggleInputVisibility("street")}>
                            Ulica
                            {filters.street && (
                                <FontAwesomeIcon
                                    icon={faFilter}
                                    style={{
                                        marginLeft: "8px",
                                        color: "#ccc",
                                        cursor: "pointer",
                                    }}
                                />
                            )}
                            {streetInputVisible && (
                                <div className="dropdown-overlay">
                                    <input
                                        type="text"
                                        value={filters.street}
                                        onChange={handleStreetFilterChange}
                                        placeholder="Wpisz nazwę ulicy..."
                                        autoFocus
                                        onBlur={() =>
                                            toggleInputVisibility("street")
                                        }
                                    />
                                </div>
                            )}
                        </th>

                        <th
                            onClick={() =>
                                toggleInputVisibility("house_number")
                            }
                        >
                            Nr. budynku
                            {filters.house_number && (
                                <FontAwesomeIcon
                                    icon={faFilter}
                                    style={{
                                        marginLeft: "8px",
                                        color: "#ccc",
                                        cursor: "pointer",
                                    }}
                                />
                            )}
                            {houseNumberInputVisible && (
                                <div className="dropdown-overlay">
                                    <input
                                        type="text"
                                        value={filters.house_number}
                                        onChange={handleHouseNumberFilterChange}
                                        placeholder="Wpisz nr. budynku..."
                                        autoFocus
                                        onBlur={() =>
                                            toggleInputVisibility(
                                                "house_number"
                                            )
                                        }
                                    />
                                </div>
                            )}
                        </th>
                        <th
                            onClick={() =>
                                toggleInputVisibility("apartment_number")
                            }
                        >
                            Nr. mieszkania
                            {filters.apartment_number && (
                                <FontAwesomeIcon
                                    icon={faFilter}
                                    style={{
                                        marginLeft: "8px",
                                        color: "#ccc",
                                        cursor: "pointer",
                                    }}
                                />
                            )}
                            {apartmentNumberInputVisible && (
                                <div className="dropdown-overlay">
                                    <input
                                        type="text"
                                        value={filters.apartment_number}
                                        onChange={
                                            handleApartmentNumberFilterChange
                                        }
                                        placeholder="Wpisz nr. mieszkania..."
                                        autoFocus
                                        onBlur={() =>
                                            toggleInputVisibility(
                                                "apartment_number"
                                            )
                                        }
                                    />
                                </div>
                            )}
                        </th>
                        <th onClick={() => toggleInputVisibility("city")}>
                            Miasto
                            {filters.city && (
                                <FontAwesomeIcon
                                    icon={faFilter}
                                    style={{
                                        marginLeft: "8px",
                                        color: "#ccc",
                                        cursor: "pointer",
                                    }}
                                />
                            )}
                            {cityInputVisible && (
                                <div className="dropdown-overlay">
                                    <input
                                        type="text"
                                        value={filters.city}
                                        onChange={handleCityFilterChange}
                                        placeholder="Wpisz Miasto..."
                                        autoFocus
                                        onBlur={() =>
                                            toggleInputVisibility("city")
                                        }
                                    />
                                </div>
                            )}
                        </th>
                        <th onClick={() => toggleInputVisibility("zip_code")}>
                            Kod pocztowy
                            {filters.zip_code && (
                                <FontAwesomeIcon
                                    icon={faFilter}
                                    style={{
                                        marginLeft: "8px",
                                        color: "#ccc",
                                        cursor: "pointer",
                                    }}
                                />
                            )}
                            {zipCodeInputVisible && (
                                <div className="dropdown-overlay">
                                    <input
                                        type="text"
                                        value={filters.zip_code}
                                        onChange={handleZipCodeFilterChange}
                                        placeholder="Wpisz kod pocztowy..."
                                        autoFocus
                                        onBlur={() =>
                                            toggleInputVisibility("zip_code")
                                        }
                                    />
                                </div>
                            )}
                        </th>
                    </tr>
                </thead>
                <tbody>
                    {sortedUsers.map((user) => (
                        <tr key={user.id}>
                            <td>{user.client_id}</td>
                            <td>{user.user_id}</td>
                            <td>{user.name}</td>
                            <td>{user.surname}</td>
                            <td>{user.phone_number}</td>
                            <td>{user.street}</td>
                            <td>{user.house_number}</td>
                            <td>{user.apartment_number}</td>
                            <td>{user.city}</td>
                            <td>{user.zip_code}</td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </>
    );
}
