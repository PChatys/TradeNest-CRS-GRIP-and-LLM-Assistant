import React, { useEffect, useState } from "react";
import axios from "axios";
import Loading from "@/Components/Loading";
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome";
import { faFilter } from "@fortawesome/free-solid-svg-icons";

export default function SellerOpinionList() {
    const [opinions, setOpinions] = useState([]);
    const [loading, setLoading] = useState(true);
    const [sortConfig, setSortConfig] = useState({ key: "", direction: "asc" });
    const [filters, setFilters] = useState({
        content: "",
        email: "",
        rating: [],
    });
    const [dropdownVisible, setDropdownVisible] = useState(null);
    const [contentInputVisible, setContentInputVisible] = useState(false);
    const [emailInputVisible, setEmailInputVisible] = useState(false);
    const [selectedOpinionId, setSelectedOpinionId] = useState(null);

    useEffect(() => {
        const fetchOpinions = async () => {
            try {
                const response = await axios.get("/api/rating_sellers/list");
                setOpinions(response.data.data);
            } catch (error) {
                console.error("Error fetching opinions:", error);
            } finally {
                setLoading(false);
            }
        };
        fetchOpinions();
    }, []);

    if (loading) return <Loading />;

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

            if (Array.isArray(updatedFilters[column])) {
                // Handle array filters (like 'rating')
                const normalizedValue = String(value); // Ensure consistent comparison
                if (updatedFilters[column].includes(normalizedValue)) {
                    updatedFilters[column] = updatedFilters[column].filter(
                        (item) => item !== normalizedValue
                    );
                } else {
                    updatedFilters[column].push(normalizedValue);
                }
            } else {
                // Handle string filters (like 'content' and 'email')
                updatedFilters[column] = value;
            }

            return updatedFilters;
        });
    };

    const handleContentFilterChange = (e) => {
        handleFilterChange("content", e.target.value);
    };
    const handleEmailFilterChange = (e) => {
        handleFilterChange("email", e.target.value);
    };

    const toggleDropdown = (column) => {
        setDropdownVisible(dropdownVisible === column ? null : column);
    };

    const getUniqueValues = (key) => {
        return [
            ...new Set((opinions || []).map((opinion) => String(opinion[key]))),
        ];
    };

    const handleRowClick = (ratingId) => {
        setSelectedOpinionId(selectedOpinionId === ratingId ? null : ratingId); // Toggle visibility of options
    };

    const filteredOpinions = (opinions || []).filter((opinion) => {
        return (
            (filters.content === "" ||
                (opinion.content &&
                    opinion.content
                        .toLowerCase()
                        .includes(filters.content.toLowerCase()))) &&
            (filters.email === "" ||
                (opinion.user &&
                    opinion.user.email &&
                    opinion.user.email
                        .toLowerCase()
                        .includes(filters.email.toLowerCase()))) &&
            (filters.rating.length === 0 ||
                filters.rating.includes(String(opinion.rating)))
        );
    });

    const sortedOpinions = [...filteredOpinions].sort((a, b) => {
        if (sortConfig.key) {
            const aValue = a[sortConfig.key];
            const bValue = b[sortConfig.key];
            if (aValue < bValue) return sortConfig.direction === "asc" ? -1 : 1;
            if (aValue > bValue) return sortConfig.direction === "asc" ? 1 : -1;
        }
        return 0;
    });

    const handleEmailHeaderClick = () => {
        setEmailInputVisible(!emailInputVisible);
    };

    const handleContentHeaderClick = () => {
        setContentInputVisible(!contentInputVisible);
    };

    const deleteOpinion = async (OpinionId) => {
        const confirmDelete = window.confirm(
            "Czy na pewno chcesz usunąć tą opinie?"
        );
        if (!confirmDelete) {
            return; // If user cancels, stop the deletion process
        }

        try {
            await axios.delete(`/api/rating_sellers/delete/${OpinionId}`);
            setOpinions((prevOpinions) =>
                (prevOpinions || []).filter(
                    (opinion) => opinion.rating_id !== OpinionId
                )
            );
        } catch (error) {
            console.error("Error deleting rating:", error);
        }
    };

    return (
        <>
            <h2>Lista Opini</h2>
            <table className="mainTable">
                <thead>
                    <tr>
                        <th>Id oceny</th>
                        <th>Id sprzedawcy</th>
                        <th>Id uży.</th>
                        <th onClick={handleEmailHeaderClick}>
                            Email
                            {filters.email && (
                                <FontAwesomeIcon
                                    icon={faFilter}
                                    style={{
                                        marginLeft: "8px",
                                        color: "#ccc",
                                        cursor: "pointer",
                                    }}
                                    onClick={() => setEmailInputVisible(true)}
                                />
                            )}
                            {emailInputVisible && (
                                <div className="dropdown-overlay">
                                    <input
                                        type="text"
                                        value={filters.email}
                                        onChange={handleEmailFilterChange}
                                        placeholder="Wpisz email..."
                                        autoFocus
                                        onBlur={() =>
                                            setEmailInputVisible(false)
                                        }
                                    />
                                </div>
                            )}
                        </th>
                        <th onClick={() => toggleDropdown("rating")}>
                            Ocena
                            {dropdownVisible === "rating" && (
                                <div className="dropdown">
                                    {getUniqueValues("rating").map((rating) => (
                                        <label key={rating}>
                                            <input
                                                type="checkbox"
                                                checked={filters.rating.includes(
                                                    rating
                                                )}
                                                onChange={() =>
                                                    handleFilterChange(
                                                        "rating",
                                                        rating
                                                    )
                                                }
                                            />
                                            {rating}
                                        </label>
                                    ))}
                                </div>
                            )}
                            {filters.rating.length > 0 && (
                                <FontAwesomeIcon
                                    icon={faFilter}
                                    style={{ marginLeft: "8px", color: "#ccc" }}
                                />
                            )}
                        </th>
                        <th onClick={handleContentHeaderClick}>
                            Treść
                            {filters.content && (
                                <FontAwesomeIcon
                                    icon={faFilter}
                                    style={{
                                        marginLeft: "8px",
                                        color: "#ccc",
                                        cursor: "pointer",
                                    }}
                                    onClick={() => setContentInputVisible(true)}
                                />
                            )}
                            {contentInputVisible && (
                                <div className="dropdown-overlay">
                                    <input
                                        type="text"
                                        value={filters.content}
                                        onChange={handleContentFilterChange}
                                        placeholder="Wpisz treść..."
                                        autoFocus
                                        onBlur={() =>
                                            setEmailInputVisible(false)
                                        }
                                    />
                                </div>
                            )}
                        </th>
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
                    {sortedOpinions.map((opinion) => (
                        <React.Fragment key={opinion.rating_id}>
                            <tr
                                onClick={() =>
                                    handleRowClick(opinion.rating_id)
                                }
                            >
                                <td>{opinion.rating_id}</td>
                                <td>{opinion.seller_id}</td>
                                <td>{opinion.user_id}</td>
                                <td>{opinion.user.email}</td>
                                <td>{opinion.rating}</td>
                                <td>{opinion.content}</td>
                                <td>
                                    {" "}
                                    {new Date(
                                        opinion.created_at
                                    ).toLocaleString()}
                                </td>
                                <td>
                                    {" "}
                                    {new Date(
                                        opinion.updated_at
                                    ).toLocaleString()}
                                </td>
                            </tr>
                            {selectedOpinionId === opinion.rating_id && (
                                <tr>
                                    <td colSpan="8">
                                        <button
                                            className="del-button"
                                            onClick={() =>
                                                deleteOpinion(opinion.rating_id)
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
                    ))}
                </tbody>
            </table>
        </>
    );
}
