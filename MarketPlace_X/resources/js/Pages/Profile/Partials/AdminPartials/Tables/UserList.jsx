import React, { useEffect, useState } from "react";
import axios from "axios";
import Loading from "@/Components/Loading";
import Toast from "@/Components/Toast";
import PaginationComponent from "@/Components/PaginationComponent";
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome";
import { faFilter } from "@fortawesome/free-solid-svg-icons";

export default function UserList() {
    const [users, setUsers] = useState([]);
    const [loading, setLoading] = useState(true);
    const [toastType, setToastType] = useState(null);
    const [toastMessage, setToastMessage] = useState("");
    const [sortConfig, setSortConfig] = useState({ key: "", direction: "asc" });
    const [filters, setFilters] = useState({
        role: [],
        status: [],
        type: [],
        email: "", // Add email filter state
    });
    const [pagination, setPagination] = useState({
        current_page: 1,
        last_page: 1,
        total: 0,
    });
    const [dropdownVisible, setDropdownVisible] = useState(null);
    const [selectedUserId, setSelectedUserId] = useState(null); // State to track selected user
    const [emailInputVisible, setEmailInputVisible] = useState(false); // State to toggle email input field

    const triggerToast = (type, message) => {
        setToastType(null);
        setToastMessage("");

        setTimeout(() => {
            setToastType(type);
            setToastMessage(message);
        }, 100);
    };

    useEffect(() => {
        const fetchUsers = async () => {
            try {
                const response = await axios.get("api/users/list");
                setUsers(response.data.data);
                setPagination({
                    current_page: response.data.current_page,
                    last_page: response.data.last_page,
                    total: response.data.total,
                });
            } catch (error) {
                console.error("Error fetching users:", error);
            } finally {
                setLoading(false);
            }
        };
        fetchUsers();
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

    const handleEmailFilterChange = (e) => {
        setFilters({ ...filters, email: e.target.value }); // Update email filter state
    };

    const toggleDropdown = (column) => {
        setDropdownVisible(dropdownVisible === column ? null : column);
    };

    const getUniqueValues = (key) => {
        return [...new Set(users.map((user) => user[key]))];
    };

    const filteredUsers = users.filter((user) => {
        return (
            (filters.role.length === 0 ||
                (user.role && filters.role.includes(user.role))) &&
            (filters.status.length === 0 ||
                (user.status && filters.status.includes(user.status))) &&
            (filters.type.length === 0 ||
                (user.type && filters.type.includes(user.type))) &&
            (filters.email === "" ||
                (user.email &&
                    user.email
                        .toLowerCase()
                        .includes(filters.email.toLowerCase())))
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

    const deleteUser = async (userId) => {
        const confirmDelete = window.confirm(
            "Czy na pewno chcesz usunąć tego użytkownika?"
        );
        if (!confirmDelete) {
            return; // If user cancels, stop the deletion process
        }

        try {
            await axios.delete("api/users/delete/", {
                data: { user_id: userId },
            });
            alert("Użytkownik usunięty");
            setUsers(users.filter((user) => user.id !== userId)); // Remove user from list after successful deletion
        } catch (error) {
            console.error("Error deleting user:", error);
        }
    };

    const toggleBlockUser = async (userId, isCurrentlyBlocked, role) => {
        if (role === "admin") {
            triggerToast(
                "warning",
                "Nie można zablokować użytkownika z rolą Administrator."
            );
            return;
        }
        try {
            const response = await axios.put(
                `/api/users/update_is_blocked?user_id=${userId}`
            );

            if (response.status === 200) {
                triggerToast("success", response.data.message);

                setUsers((prevUsers) =>
                    prevUsers.map((user) =>
                        user.id === userId
                            ? { ...user, is_blocked: !isCurrentlyBlocked }
                            : user
                    )
                );
            } else {
                console.warn(
                    "Nie udało się zaktualizować statusu blokady:",
                    response.data.error || "Nieznany błąd"
                );
                triggerToast("error", response.data.error || "Nieznany błąd");
            }
        } catch (error) {
            console.error("Błąd podczas zmiany statusu blokady:", error);
            triggerToast(
                "error",
                "Wystąpił błąd podczas zmiany statusu blokady użytkownika."
            );
        }
    };

    const handleRowClick = (userId) => {
        setSelectedUserId(selectedUserId === userId ? null : userId); // Toggle visibility of options
    };

    const handleEmailHeaderClick = () => {
        setEmailInputVisible(!emailInputVisible); // Toggle email input visibility
    };

    const handlePageChange = (event, pageNumber) => {
        setCurrentPage(pageNumber); // Update the current page state
    };

    return (
        <>
            <h2>Lista Użytkowników</h2>
            <table className="mainTable">
                <thead>
                    <tr>
                        <th>ID</th>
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
                                    onClick={() => setEmailInputVisible(true)} // Show input on click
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
                                        } // Close input field on blur
                                    />
                                </div>
                            )}
                        </th>
                        <th onClick={() => toggleDropdown("role")}>
                            Rola
                            {dropdownVisible === "role" && (
                                <div className="dropdown">
                                    {getUniqueValues("role").map((role) => (
                                        <label key={role}>
                                            <input
                                                type="checkbox"
                                                checked={filters.role.includes(
                                                    role
                                                )}
                                                onChange={() =>
                                                    handleFilterChange(
                                                        "role",
                                                        role
                                                    )
                                                }
                                            />
                                            {role}
                                        </label>
                                    ))}
                                </div>
                            )}
                            {filters.role.length > 0 && (
                                <FontAwesomeIcon
                                    icon={faFilter}
                                    style={{ marginLeft: "8px", color: "#ccc" }}
                                />
                            )}
                        </th>
                        <th onClick={() => toggleDropdown("status")}>
                            Status
                            {dropdownVisible === "status" && (
                                <div className="dropdown">
                                    {getUniqueValues("status").map((status) => (
                                        <label key={status}>
                                            <input
                                                type="checkbox"
                                                checked={filters.status.includes(
                                                    status
                                                )}
                                                onChange={() =>
                                                    handleFilterChange(
                                                        "status",
                                                        status
                                                    )
                                                }
                                            />
                                            {status}
                                        </label>
                                    ))}
                                </div>
                            )}
                            {filters.status.length > 0 && (
                                <FontAwesomeIcon
                                    icon={faFilter}
                                    style={{ marginLeft: "8px", color: "#ccc" }}
                                />
                            )}
                        </th>
                        <th onClick={() => toggleDropdown("type")}>
                            Typ
                            {dropdownVisible === "type" && (
                                <div className="dropdown">
                                    {getUniqueValues("type").map((type) => (
                                        <label key={type}>
                                            <input
                                                type="checkbox"
                                                checked={filters.type.includes(
                                                    type
                                                )}
                                                onChange={() =>
                                                    handleFilterChange(
                                                        "type",
                                                        type
                                                    )
                                                }
                                            />
                                            {type}
                                        </label>
                                    ))}
                                </div>
                            )}
                            {filters.type.length > 0 && (
                                <FontAwesomeIcon
                                    icon={faFilter}
                                    style={{ marginLeft: "8px", color: "#ccc" }}
                                />
                            )}
                        </th>
                        <th onClick={() => handleSort("email_verified_at")}>
                            Email Zweryfikowano
                            {sortConfig.key === "email_verified_at" &&
                                (sortConfig.direction === "asc" ? " ↑" : " ↓")}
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
                    {sortedUsers.map((user) => (
                        <React.Fragment key={user.id}>
                            <tr
                                onClick={() => handleRowClick(user.id)}
                                className={`user-row ${
                                    selectedUserId === user.id
                                        ? "expanded one"
                                        : ""
                                } ${user.is_blocked ? "blocked" : ""}`}
                            >
                                <td>{user.id}</td>
                                <td>{user.email}</td>
                                <td>{user.role}</td>
                                <td>{user.status}</td>
                                <td>{user.type}</td>
                                <td>
                                    {new Date(
                                        user.email_verified_at
                                    ).toLocaleString()}
                                </td>
                                <td>
                                    {new Date(user.created_at).toLocaleString()}
                                </td>
                                <td>
                                    {new Date(user.updated_at).toLocaleString()}
                                </td>
                            </tr>
                            {selectedUserId === user.id && (
                                <tr
                                    className={`user-row ${
                                        selectedUserId === user.id
                                            ? "expanded"
                                            : ""
                                    }`}
                                >
                                    <td colSpan="8">
                                        <button
                                            className="del-button"
                                            onClick={() => deleteUser(user.id)}
                                        >
                                            Usuń
                                        </button>
                                        <button className="edit-button">
                                            Edytuj
                                        </button>
                                        {user.role !== "admin" ? (
                                            <button
                                                className="block-button"
                                                onClick={() =>
                                                    toggleBlockUser(
                                                        user.id,
                                                        user.is_blocked,
                                                        user.role
                                                    )
                                                }
                                            >
                                                {user.is_blocked
                                                    ? "Odblokuj"
                                                    : "Zablokuj"}
                                            </button>
                                        ) : null}
                                    </td>
                                </tr>
                            )}
                        </React.Fragment>
                    ))}
                </tbody>
            </table>
            <PaginationComponent
                currentPage={pagination.current_page}
                totalPages={pagination.last_page}
                handlePageChange={handlePageChange}
            />
            <Toast type={toastType} message={toastMessage} />
        </>
    );
}
