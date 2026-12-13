import React, { useEffect, useState } from "react";
import axios from "axios";
import Loading from "@/Components/Loading";
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome";
import { faFilter } from "@fortawesome/free-solid-svg-icons";

export default function GroupCategories() {
    const [categories, setCategories] = useState([]);
    const [loading, setLoading] = useState(true);
    const [sortConfig, setSortConfig] = useState({ key: "", direction: "asc" });
    const [filters, setFilters] = useState({
        name: "",
    });
    const [selectedCategoryId, setSelectedCategoryId] = useState(null);
    const [nameInputVisible, setNameInputVisible] = useState(false);

    useEffect(() => {
        const fetchCategories = async () => {
            try {
                const response = await axios.get("/api/categories/list");
                // Check if response data is in the expected format
                setCategories(response.data);
            } catch (error) {
                console.error("Error fetching main categories:", error);
                setCategories([]); // In case of an error, set categories to an empty array
            } finally {
                setLoading(false);
            }
        };
        fetchCategories();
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

    const toggleInputVisibility = (field) => {
        switch (field) {
            case "name":
                setNameInputVisible(!nameInputVisible);
                break;
            default:
                break;
        }
    };

    // Filter the categories based on the filter criteria
    const filteredCategories = categories
        .map((mainCategory) => {
            const filteredGroupCategories = mainCategory.group_category.filter(
                (groupCategory) => {
                    return (
                        filters.name === "" ||
                        groupCategory.name
                            .toLowerCase()
                            .includes(filters.name.toLowerCase())
                    );
                }
            );
            return { ...mainCategory, group_category: filteredGroupCategories };
        })
        .filter((mainCategory) => mainCategory.group_category.length > 0);

    const sortedCategories = [...filteredCategories].sort((a, b) => {
        if (sortConfig.key) {
            const aValue = a[sortConfig.key];
            const bValue = b[sortConfig.key];
            if (aValue < bValue) return sortConfig.direction === "asc" ? -1 : 1;
            if (aValue > bValue) return sortConfig.direction === "asc" ? 1 : -1;
        }
        return 0;
    });

    const handleRowClick = (categoryId) => {
        setSelectedCategoryId(
            selectedCategoryId === categoryId ? null : categoryId
        );
    };

    return (
        <>
            <h2>Lista grup kategorii</h2>
            <table className="mainTable">
                <thead>
                    <tr>
                        <th>Id głównej kategorii</th>
                        <th>Id grupy kategorii</th>
                        <th onClick={() => toggleInputVisibility("name")}>
                            Nazwa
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
                                        placeholder="Wpisz nazwę..."
                                        autoFocus
                                        onBlur={() =>
                                            toggleInputVisibility("name")
                                        }
                                    />
                                </div>
                            )}
                        </th>
                    </tr>
                </thead>
                <tbody>
                    {sortedCategories.map((mainCategory) => (
                        <React.Fragment key={mainCategory.main_category_id}>
                            {mainCategory.group_category.map(
                                (groupCategory) => (
                                    <React.Fragment
                                        key={groupCategory.group_category_id}
                                    >
                                        <tr
                                            onClick={() =>
                                                handleRowClick(
                                                    groupCategory.group_category_id
                                                )
                                            }
                                        >
                                            <td>
                                                <section className="flex">
                                                    {
                                                        mainCategory.main_category_id
                                                    }
                                                    <section className="description-id">
                                                        {" "}
                                                        {" (" +
                                                            mainCategory.name +
                                                            ") "}
                                                    </section>
                                                </section>
                                            </td>
                                            <td>
                                                {
                                                    groupCategory.group_category_id
                                                }
                                            </td>
                                            <td>{groupCategory.name}</td>
                                        </tr>
                                        {selectedCategoryId ===
                                            groupCategory.group_category_id && (
                                            <tr>
                                                <td colSpan="3">
                                                    <button
                                                        className="del-button"
                                                        onClick={() =>
                                                            deleteCategory(
                                                                groupCategory.group_category_id
                                                            )
                                                        }
                                                    >
                                                        Usuń
                                                    </button>
                                                    <button className="edit-button">
                                                        Edytuj
                                                    </button>
                                                </td>
                                            </tr>
                                        )}
                                    </React.Fragment>
                                )
                            )}
                        </React.Fragment>
                    ))}
                </tbody>
            </table>
        </>
    );
}
