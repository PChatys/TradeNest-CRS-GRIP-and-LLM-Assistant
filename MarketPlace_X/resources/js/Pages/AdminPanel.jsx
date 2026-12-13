import React, { useState } from "react";
import "../../css/AdminPanel.css";
import AdminNavbar from "./Profile/Partials/AdminPartials/AdminNavbar";
import Footer from "@/Components/Footer";
import UserList from "./Profile/Partials/AdminPartials/Tables/UserList";
import SellerList from "./Profile/Partials/AdminPartials/Tables/SellerList";
import ClientList from "./Profile/Partials/AdminPartials/Tables/ClientList";
import EmployeeList from "./Profile/Partials/AdminPartials/Tables/EmployeeList";
import OpinionList from "./Profile/Partials/AdminPartials/Tables/OpinionList";
import SellerOpinionList from "./Profile/Partials/AdminPartials/Tables/SellerOpinionList";
import MainCategories from "./Profile/Partials/AdminPartials/Tables/MainCategories";
import GroupCategories from "./Profile/Partials/AdminPartials/Tables/GroupCategories";
import SubCategories from "./Profile/Partials/AdminPartials/Tables/SubCategories";
import ProductsList from "./Profile/Partials/AdminPartials/Tables/ProductsList";
import OrdersList from "./Profile/Partials/AdminPartials/Tables/OrdersList";
import ArchiveOrdersList from "./Profile/Partials/AdminPartials/Tables/ArchiveOrdersList";
import PackagesList from "./Profile/Partials/AdminPartials/Tables/PackagesList";
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome";
import { faArrowTurnUp } from "@fortawesome/free-solid-svg-icons";

export default function AdminPanel({ auth }) {
    const [selectedList, setSelectedList] = useState(null);

    const renderTable = () => {
        switch (selectedList) {
            case "users":
                return <UserList />;
            case "sellers":
                return <SellerList />;
            case "clients":
                return <ClientList />;
            case "employee":
                return <EmployeeList />;
            case "opinions":
                return <OpinionList />;
            case "sellerOpinions":
                return <SellerOpinionList />;
            case "mainCategories":
                return <MainCategories />;
            case "groupCategories":
                return <GroupCategories />;
            case "subCategories":
                return <SubCategories />;
            case "products":
                return <ProductsList />;
            case "orders":
                return <OrdersList />;
            case "archiveOrders":
                return <ArchiveOrdersList />;
            case "packages":
                return <PackagesList />;
            default:
                return <p>Wybierz listę z dostepnych opcji.</p>;
        }
    };

    return (
        <>
            <AdminNavbar user={auth.user} />
            <div className="admin-panel">
                <div className="list-selector">
                    <ul className="tree-view">
                        <li>
                            <button
                                onClick={() => setSelectedList("users")}
                                className={
                                    selectedList === "users" ? "active" : ""
                                }
                            >
                                Użytkownicy
                            </button>
                            <ul>
                                <li>
                                    <button
                                        onClick={() =>
                                            setSelectedList("employee")
                                        }
                                        className={
                                            selectedList === "employee"
                                                ? "active"
                                                : ""
                                        }
                                    >
                                        <FontAwesomeIcon
                                            icon={faArrowTurnUp}
                                            className="fa-rotate-90"
                                        />{" "}
                                        Pracownicy
                                    </button>
                                </li>
                                <li>
                                    <button
                                        onClick={() =>
                                            setSelectedList("sellers")
                                        }
                                        className={
                                            selectedList === "sellers"
                                                ? "active"
                                                : ""
                                        }
                                    >
                                        <FontAwesomeIcon
                                            icon={faArrowTurnUp}
                                            className="fa-rotate-90"
                                        />{" "}
                                        Sprzedawcy
                                    </button>
                                </li>
                                <li>
                                    <button
                                        onClick={() =>
                                            setSelectedList("clients")
                                        }
                                        className={
                                            selectedList === "clients"
                                                ? "active"
                                                : ""
                                        }
                                    >
                                        <FontAwesomeIcon
                                            icon={faArrowTurnUp}
                                            className="fa-rotate-90"
                                        />{" "}
                                        Klienci
                                    </button>
                                </li>
                            </ul>
                        </li>
                        <li>
                            Opinie
                            <ul>
                                <li>
                                    <button
                                        onClick={() =>
                                            setSelectedList("opinions")
                                        }
                                        className={
                                            selectedList === "opinions"
                                                ? "active"
                                                : ""
                                        }
                                    >
                                        <FontAwesomeIcon
                                            icon={faArrowTurnUp}
                                            className="fa-rotate-90"
                                        />{" "}
                                        Opinie produktów
                                    </button>
                                </li>
                                <li>
                                    <button
                                        onClick={() =>
                                            setSelectedList("sellerOpinions")
                                        }
                                        className={
                                            selectedList === "sellerOpinions"
                                                ? "active"
                                                : ""
                                        }
                                    >
                                        <FontAwesomeIcon
                                            icon={faArrowTurnUp}
                                            className="fa-rotate-90"
                                        />{" "}
                                        Opinie sprzedawców
                                    </button>
                                </li>
                            </ul>
                        </li>
                        <li>
                            Kategorie
                            <ul>
                                <li>
                                    <button
                                        onClick={() =>
                                            setSelectedList("mainCategories")
                                        }
                                        className={
                                            selectedList === "mainCategories"
                                                ? "active"
                                                : ""
                                        }
                                    >
                                        <FontAwesomeIcon
                                            icon={faArrowTurnUp}
                                            className="fa-rotate-90"
                                        />{" "}
                                        Kategorie główne
                                    </button>
                                </li>
                                <li>
                                    <button
                                        onClick={() =>
                                            setSelectedList("groupCategories")
                                        }
                                        className={
                                            selectedList === "groupCategories"
                                                ? "active"
                                                : ""
                                        }
                                    >
                                        <FontAwesomeIcon
                                            icon={faArrowTurnUp}
                                            className="fa-rotate-90"
                                        />{" "}
                                        Grupy kategorii
                                    </button>
                                </li>
                                <li>
                                    <button
                                        onClick={() =>
                                            setSelectedList("subCategories")
                                        }
                                        className={
                                            selectedList === "subCategories"
                                                ? "active"
                                                : ""
                                        }
                                    >
                                        <FontAwesomeIcon
                                            icon={faArrowTurnUp}
                                            className="fa-rotate-90"
                                        />{" "}
                                        Sub kategorie
                                    </button>
                                </li>
                            </ul>
                        </li>
                        <li>
                            <button
                                onClick={() => setSelectedList("products")}
                                className={
                                    selectedList === "products" ? "active" : ""
                                }
                            >
                                Produkty
                            </button>
                        </li>
                        <li>
                            Zamówienia
                            <ul>
                                <li>
                                    <button
                                        onClick={() =>
                                            setSelectedList("orders")
                                        }
                                        className={
                                            selectedList === "orders"
                                                ? "active"
                                                : ""
                                        }
                                    >
                                        <FontAwesomeIcon
                                            icon={faArrowTurnUp}
                                            className="fa-rotate-90"
                                        />{" "}
                                        Aktualne zamówienia
                                    </button>
                                </li>
                                <li>
                                    <button
                                        onClick={() =>
                                            setSelectedList("archiveOrders")
                                        }
                                        className={
                                            selectedList === "archiveOrders"
                                                ? "active"
                                                : ""
                                        }
                                    >
                                        <FontAwesomeIcon
                                            icon={faArrowTurnUp}
                                            className="fa-rotate-90"
                                        />{" "}
                                        Archiwalne zamówienia
                                    </button>
                                </li>
                            </ul>
                        </li>
                        <li>
                            <button
                                onClick={() => setSelectedList("packages")}
                                className={
                                    selectedList === "packages" ? "active" : ""
                                }
                            >
                                Dostawcy / Paczki
                            </button>
                        </li>
                    </ul>
                </div>

                <div className="table-container">{renderTable()}</div>
            </div>
            <Footer />
        </>
    );
}
