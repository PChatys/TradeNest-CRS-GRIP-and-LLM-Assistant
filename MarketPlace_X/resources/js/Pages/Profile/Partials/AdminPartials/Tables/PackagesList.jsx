import React, { useEffect, useState } from "react";
import axios from "axios";
import Loading from "@/Components/Loading";
import PaginationComponent from "@/Components/PaginationComponent";
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome";
import { faFilter } from "@fortawesome/free-solid-svg-icons";
import Toast from "@/Components/Toast";

export default function PackagesList() {
    const [products, setProducts] = useState([]);
    const [pagination, setPagination] = useState({
        current_page: 1,
        last_page: 1,
        total: 0,
    });
    const [sortConfig, setSortConfig] = useState({ key: "", direction: "asc" });
    const [filters, setFilters] = useState({
        company: [],
        package_type: [],
    });
    const [loading, setLoading] = useState(true);
    const [dropdownVisible, setDropdownVisible] = useState(null);
    const [selectedPackageId, setSelectedPackageId] = useState(null);
    const [toastType, setToastType] = useState(null);
    const [toastMessage, setToastMessage] = useState("");

    const [formData, setFormData] = useState({
        company: "",
        height: "",
        length: "",
        package_type: "",
        price: "",
        size_category: "",
        volume: "",
        weight: "",
        width: "",
    });

    const triggerToast = (type, message) => {
        setToastType(null);
        setToastMessage("");

        setTimeout(() => {
            setToastType(type);
            setToastMessage(message);
        }, 100);
    };

    useEffect(() => {
        const fetchPackages = async (page = 1) => {
            try {
                const response = await axios.get(
                    `/api/package/list?page=${page}`
                );
                // Check if response data is in the expected format
                setProducts(response.data.data);
                setPagination({
                    current_page: response.data.current_page,
                    last_page: response.data.last_page,
                    total: response.data.total,
                });
            } catch (error) {
                console.error("Error fetching packages:", error);
                setProducts([]); // In case of an error, set categories to an empty array
            } finally {
                setLoading(false);
            }
        };
        fetchPackages(pagination.current_page);
    }, [pagination.current_page]);

    const handlePageChange = (event, value) => {
        setPagination((prev) => ({ ...prev, current_page: value })); // Update current page
    };

    const handleSort = (key) => {
        let direction = "asc";
        if (sortConfig.key === key && sortConfig.direction === "asc") {
            direction = "desc";
        }
        setSortConfig({ key, direction });
    };

    const handleFilterChange = (column, value) => {
        setFilters((prevFilters) => {
            const updatedFilters = { ...prevFilters };
            if (updatedFilters[column].includes(value)) {
                updatedFilters[column] = updatedFilters[column].filter(
                    (item) => item !== value
                );
            } else {
                updatedFilters[column].push(value);
            }
            return updatedFilters;
        });
    };

    const toggleDropdown = (column) => {
        setDropdownVisible(dropdownVisible === column ? null : column);
    };

    const getUniqueValues = (key) => {
        return [...new Set(products.map((product) => product[key]))];
    };

    const filteredProducts = products.filter((product) => {
        return (
            (filters.company.length === 0 ||
                (product.company &&
                    filters.company.includes(product.company))) &&
            (filters.package_type.length === 0 ||
                (product.package_type &&
                    filters.package_type.includes(product.package_type)))
        );
    });

    const sortedProducts = [...filteredProducts].sort((a, b) => {
        if (sortConfig.key) {
            const aValue = a[sortConfig.key];
            const bValue = b[sortConfig.key];
            if (aValue < bValue) return sortConfig.direction === "asc" ? -1 : 1;
            if (aValue > bValue) return sortConfig.direction === "asc" ? 1 : -1;
        }
        return 0;
    });

    const handleRowClick = (package_id) => {
        setSelectedPackageId(
            selectedPackageId === package_id ? null : package_id
        );
    };

    const handleDeletePackage = async (packageId) => {
        const confirmDelete = window.confirm(
            "Czy na pewno chcesz usunąć paczkę?"
        );
        if (!confirmDelete) {
            return;
        }
        try {
            await axios.delete("/api/package/delete", {
                data: { package_id: packageId },
            });
            alert("Paczka usunieta");
            setProducts((prev) =>
                prev.filter((pkg) => pkg.package_id !== packageId)
            );
        } catch (error) {
            console.error("Error deleting package:", error);
            alert("Failed to delete package.");
        }
    };

    const handleChange = (e) => {
        const { name, value } = e.target;
        setFormData((prevData) => ({
            ...prevData,
            [name]: value,
        }));
    };

    const handleSubmit = async () => {
        try {
            const updatedFormData = {
                ...formData,
                volume: formData.width * formData.length * formData.height,
            };

            const response = await axios.post(
                "/api/package/store",
                updatedFormData
            );

            if (response.data.success === true) {
                triggerToast("success", response.data.message);
            } else {
                triggerToast("error", response.data.message);
            }

            setFormData({
                company: "",
                height: "",
                length: "",
                package_type: "",
                price: "",
                size_category: "",
                volume: "",
                weight: "",
                width: "",
            });
        } catch (error) {
            console.error("Error during adding package:", error);
        }
    };

    if (loading) return <Loading />;

    return (
        <>
            <h2>Lista paczek</h2>
            <div className="admin-add-form">
                <table>
                    <tr>
                        <td>
                            <select
                                id="company"
                                name="company"
                                value={formData.company}
                                onChange={handleChange}
                                required
                            >
                                <option value="" disabled>
                                    Wybierz firmę
                                </option>
                                <option value="dhl">DHL</option>
                                <option value="dpd">DPD</option>
                                <option value="fedex">FedEx</option>
                            </select>
                        </td>
                        <td>
                            <select
                                id="package_type"
                                name="package_type"
                                value={formData.package_type}
                                onChange={handleChange}
                                required
                            >
                                <option value="" disabled>
                                    Wybierz typ paczki
                                </option>
                                <option value="paczka-kraj">
                                    paczka krajowa
                                </option>
                            </select>
                        </td>
                        <td>
                            <select
                                id="size_category"
                                name="size_category"
                                value={formData.size_category}
                                onChange={handleChange}
                                required
                            >
                                <option value="" disabled>
                                    Wybierz kat. wielkości
                                </option>
                                <option value="S">S</option>
                                <option value="M">M</option>
                                <option value="L">L</option>
                                <option value="XS">XS</option>
                                <option value="XL">XL</option>
                                <option value="XXL">XXL</option>
                            </select>
                        </td>
                        <td>
                            <input
                                type="number"
                                id="price"
                                name="price"
                                value={formData.price}
                                onChange={handleChange}
                                required
                                placeholder="cena"
                            />
                        </td>
                        <td>
                            <input
                                type="number"
                                id="width"
                                name="width"
                                value={formData.width}
                                onChange={handleChange}
                                required
                                placeholder="szerokość"
                            />
                        </td>
                        <td>
                            <input
                                type="number"
                                id="length"
                                name="length"
                                value={formData.length}
                                onChange={handleChange}
                                required
                                placeholder="długość"
                            />
                        </td>
                        <td>
                            <input
                                type="number"
                                id="height"
                                name="height"
                                value={formData.height}
                                onChange={handleChange}
                                required
                                placeholder="wysokość"
                            />
                        </td>
                        <td>
                            <input
                                type="number"
                                id="weight"
                                name="weight"
                                value={formData.weight}
                                onChange={handleChange}
                                required
                                placeholder="waga"
                            />
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <button
                                onClick={handleSubmit}
                                className="edit-button"
                            >
                                Dodaj
                            </button>
                        </td>
                    </tr>
                </table>
            </div>
            <table className="mainTable">
                <thead>
                    <tr>
                        <th>Id paczki</th>
                        <th onClick={() => toggleDropdown("company")}>
                            Firma
                            {dropdownVisible === "company" && (
                                <div className="dropdown">
                                    {getUniqueValues("company").map(
                                        (company) => (
                                            <label key={company}>
                                                <input
                                                    type="checkbox"
                                                    checked={filters.company.includes(
                                                        company
                                                    )}
                                                    onChange={() =>
                                                        handleFilterChange(
                                                            "company",
                                                            company
                                                        )
                                                    }
                                                />
                                                {company}
                                            </label>
                                        )
                                    )}
                                </div>
                            )}
                            {filters.company.length > 0 && (
                                <FontAwesomeIcon
                                    icon={faFilter}
                                    style={{ marginLeft: "8px", color: "#ccc" }}
                                />
                            )}
                        </th>
                        <th onClick={() => toggleDropdown("package_type")}>
                            Typ paczki
                            {dropdownVisible === "package_type" && (
                                <div className="dropdown">
                                    {getUniqueValues("package_type").map(
                                        (package_type) => (
                                            <label key={package_type}>
                                                <input
                                                    type="checkbox"
                                                    checked={filters.package_type.includes(
                                                        package_type
                                                    )}
                                                    onChange={() =>
                                                        handleFilterChange(
                                                            "package_type",
                                                            package_type
                                                        )
                                                    }
                                                />
                                                {package_type}
                                            </label>
                                        )
                                    )}
                                </div>
                            )}
                            {filters.package_type.length > 0 && (
                                <FontAwesomeIcon
                                    icon={faFilter}
                                    style={{ marginLeft: "8px", color: "#ccc" }}
                                />
                            )}
                        </th>
                        <th>Kat. wielkości</th>
                        <th>Cena</th>
                        <th>Szerokość</th>
                        <th>Długość</th>
                        <th>Wysokość</th>
                        <th>Objętość</th>
                        <th>Waga</th>
                        <th onClick={() => handleSort("created_at")}>
                            Data Utworzenia
                            {sortConfig.key === "created_at" &&
                                (sortConfig.direction === "asc" ? " ↑" : " ↓")}
                        </th>
                        <th onClick={() => handleSort("updated_at")}>
                            Data Aktualizacji
                            {sortConfig.key === "updated_at" &&
                                (sortConfig.direction === "asc" ? " ↑" : " ↓")}
                        </th>
                    </tr>
                </thead>
                <tbody>
                    {sortedProducts.map((product) => (
                        <React.Fragment key={product.package_id}>
                            <tr
                                onClick={() =>
                                    handleRowClick(product.package_id)
                                }
                            >
                                <td>{product.package_id}</td>
                                <td>{product.company}</td>
                                <td>{product.package_type}</td>
                                <td>{product.size_category}</td>
                                <td>{product.price}</td>
                                <td>{product.width}</td>
                                <td>{product.length}</td>
                                <td>{product.height}</td>
                                <td>{product.volume}</td>
                                <td>{product.weight}</td>
                                <td>
                                    {new Date(
                                        product.created_at
                                    ).toLocaleString()}
                                </td>
                                <td>
                                    {new Date(
                                        product.updated_at
                                    ).toLocaleString()}
                                </td>
                            </tr>
                            {selectedPackageId === product.package_id && (
                                <tr>
                                    <td colSpan="12">
                                        <button
                                            className="del-button"
                                            onClick={() =>
                                                handleDeletePackage(
                                                    product.package_id
                                                )
                                            }
                                        >
                                            Usuń
                                        </button>
                                        {/* <button className="edit-button">
                                            Edytuj
                                        </button> */}
                                    </td>
                                </tr>
                            )}
                        </React.Fragment>
                    ))}
                </tbody>
            </table>
            {pagination.total > 0 && (
                <PaginationComponent
                    currentPage={pagination.current_page}
                    totalPages={pagination.last_page}
                    handlePageChange={handlePageChange}
                />
            )}
            <Toast type={toastType} message={toastMessage} />
        </>
    );
}
