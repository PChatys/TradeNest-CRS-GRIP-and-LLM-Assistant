import React, { useEffect, useState } from "react";
import axios from "axios";
import Loading from "@/Components/Loading";
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome";
import { faFilter } from "@fortawesome/free-solid-svg-icons";

export default function SubCategories() {
    const [categories, setCategories] = useState([]);
    const [loading, setLoading] = useState(true);
    const [sortConfig, setSortConfig] = useState({ key: "", direction: "asc" });
    const [filters, setFilters] = useState({
        mainCategory: [],
        groupCategoryId: [],
        name: "",
    });
    const [dropdownVisible, setDropdownVisible] = useState(null);
    const [selectedCategoryId, setSelectedCategoryId] = useState(null);
    const [nameInputVisible, setNameInputVisible] = useState(false);

    useEffect(() => {
        const fetchCategories = async () => {
            try {
                const response = await axios.get("/api/categories/list");
                setCategories(response.data);
            } catch (error) {
                console.error("Error fetching categories:", error);
                setCategories([]);
            } finally {
                setLoading(false);
            }
        };
        fetchCategories();
    }, []);

    if (loading) return <Loading />;

    const handleFilterChange = (column, value) => {
        setFilters((prevFilters) => {
            const newFilters = { ...prevFilters };
            if (Array.isArray(newFilters[column])) {
                if (newFilters[column].includes(value)) {
                    newFilters[column] = newFilters[column].filter(
                        (item) => item !== value
                    );
                } else {
                    newFilters[column].push(value);
                }
            } else {
                newFilters[column] = value;
            }
            return newFilters;
        });
    };

    const handleNameFilterChange = (e) => {
        handleFilterChange("name", e.target.value);
    };

    const toggleInputVisibility = (field) => {
        if (field === "name") {
            setNameInputVisible(!nameInputVisible);
        }
    };

    const filteredCategories = categories
        .map((mainCategory) => {
            // Filter by main category
            if (
                filters.mainCategory.length > 0 &&
                !filters.mainCategory.includes(mainCategory.main_category_id)
            ) {
                return null; // Skip main category if it's not selected
            }

            const filteredGroupCategories = mainCategory.group_category
                .filter((groupCategory) => {
                    // Filter by group category
                    if (
                        filters.groupCategoryId.length === 0 ||
                        filters.groupCategoryId.includes(
                            groupCategory.group_category_id
                        )
                    ) {
                        const filteredSubCategories =
                            groupCategory.category.filter(
                                (subcategory) =>
                                    (filters.name === "" ||
                                        subcategory.name
                                            .toLowerCase()
                                            .includes(
                                                filters.name.toLowerCase()
                                            )) &&
                                    (filters.mainCategory.length === 0 ||
                                        filters.mainCategory.includes(
                                            mainCategory.main_category_id
                                        ))
                            );
                        return {
                            ...groupCategory,
                            category: filteredSubCategories,
                        };
                    }
                    return null;
                })
                .filter(Boolean); // Remove null values from filtered results

            return {
                ...mainCategory,
                group_category: filteredGroupCategories,
            };
        })
        .filter((mainCategory) => mainCategory.group_category.length > 0); // Only keep categories that have filtered group categories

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

    // Updated to fetch unique main category and group category values
    const getUniqueValues = (key) => {
        if (key === "mainCategory") {
            return [
                ...new Set(
                    categories.map((category) => category.main_category_id)
                ),
            ];
        }
        if (key === "groupCategoryId") {
            return [
                ...new Set(
                    categories.flatMap((category) =>
                        category.group_category.map(
                            (groupCategory) => groupCategory.group_category_id
                        )
                    )
                ),
            ];
        }
        return [];
    };

    const toggleDropdown = (column) => {
        setDropdownVisible(dropdownVisible === column ? null : column);
    };

    return (
        <>
            <h2>Lista sub kategorii</h2>
            <table className="mainTable">
                <thead>
                    <tr>
                        <th onClick={() => toggleDropdown("mainCategory")}>
                            Id głównej kategorii
                            {dropdownVisible === "mainCategory" && (
                                <div className="dropdown">
                                    {getUniqueValues("mainCategory").map(
                                        (mainCategory) => (
                                            <label key={mainCategory}>
                                                <input
                                                    type="checkbox"
                                                    checked={filters.mainCategory.includes(
                                                        mainCategory
                                                    )}
                                                    onChange={() =>
                                                        handleFilterChange(
                                                            "mainCategory",
                                                            mainCategory
                                                        )
                                                    }
                                                />
                                                {mainCategory}
                                            </label>
                                        )
                                    )}
                                </div>
                            )}
                            {filters.mainCategory.length > 0 && (
                                <FontAwesomeIcon
                                    icon={faFilter}
                                    style={{ marginLeft: "8px", color: "#ccc" }}
                                />
                            )}
                        </th>

                        <th onClick={() => toggleDropdown("groupCategoryId")}>
                            Id grupy kategorii
                            {dropdownVisible === "groupCategoryId" && (
                                <div className="dropdown">
                                    {getUniqueValues("groupCategoryId").map(
                                        (groupCategoryId) => (
                                            <label key={groupCategoryId}>
                                                <input
                                                    type="checkbox"
                                                    checked={filters.groupCategoryId.includes(
                                                        groupCategoryId
                                                    )}
                                                    onChange={() =>
                                                        handleFilterChange(
                                                            "groupCategoryId",
                                                            groupCategoryId
                                                        )
                                                    }
                                                />
                                                {groupCategoryId}
                                            </label>
                                        )
                                    )}
                                </div>
                            )}
                            {filters.groupCategoryId.length > 0 && (
                                <FontAwesomeIcon
                                    icon={faFilter}
                                    style={{ marginLeft: "8px", color: "#ccc" }}
                                />
                            )}
                        </th>

                        <th>Id sub kategorii</th>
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
                            {mainCategory.group_category.map((groupCategory) =>
                                groupCategory.category.map((subcategory) => (
                                    <React.Fragment
                                        key={subcategory.category_id}
                                    >
                                        <tr
                                            onClick={() =>
                                                handleRowClick(
                                                    subcategory.category_id
                                                )
                                            }
                                        >
                                            <td>
                                                <section className="flex">
                                                    {
                                                        mainCategory.main_category_id
                                                    }
                                                    <section className="description-id">
                                                        {" (" +
                                                            mainCategory.name +
                                                            ") "}
                                                    </section>
                                                </section>
                                            </td>
                                            <td>
                                                <section className="flex">
                                                    {
                                                        groupCategory.group_category_id
                                                    }
                                                    <section className="description-id">
                                                        {" (" +
                                                            groupCategory.name +
                                                            ") "}
                                                    </section>
                                                </section>
                                            </td>
                                            <td>{subcategory.category_id}</td>
                                            <td>{subcategory.name}</td>
                                        </tr>
                                        {selectedCategoryId ===
                                            subcategory.category_id && (
                                            <tr>
                                                <td colSpan="4">
                                                    <button
                                                        className="del-button"
                                                        onClick={() =>
                                                            deleteCategory(
                                                                subcategory.category_id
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
                                ))
                            )}
                        </React.Fragment>
                    ))}
                </tbody>
            </table>
        </>
    );
}
