import React, { useState, useEffect } from "react";
import axios from "axios";
import Footer from "@/Components/Footer";
import MyShopNavbar from "./Profile/Partials/MyShopPartials/MyShopNavbar";
import Loading from "@/Components/Loading";
import MyShopNavigation from "./Profile/Partials/MyShopPartials/MyShopNavigation";
import Chart from "@/Components/Chart";
import "../../css/MyShop.css";

export default function MyShopStatistics({ auth }) {
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState(null);
    const [sellerId, setSellerId] = useState(null);
    const [statistics, setStatistics] = useState({
        daily: [],
        weekly: [],
        monthly: [],
        yearly: [],
    });
    const [revenue, setRevenue] = useState({
        daily: [],
        weekly: [],
        monthly: [],
        yearly: [],
    });
    const [selectedType, setSelectedType] = useState("orders");
    const [selectedPeriod, setSelectedPeriod] = useState("daily");

    useEffect(() => {
        const fetchSellerInfo = async () => {
            setLoading(true);
            try {
                const response = await axios.get(
                    `/api/sellers/show?user_id=${auth.user.id}`
                );
                if (response.data.success && response.data.seller) {
                    setSellerId(response.data.seller.seller_id);
                } else {
                    setError("Nie znaleziono sprzedawcy.");
                }
            } catch (error) {
                console.error("Failed to fetch seller information:", error);
                setError("Błąd podczas pobierania informacji o sprzedawcy.");
            } finally {
                setLoading(false);
            }
        };

        fetchSellerInfo();
    }, [auth.user.id]);

    const fillMissingDays = (data) => {
        const today = new Date();
        const startDate = new Date(today);
        startDate.setDate(today.getDate() - 6); // Ostatnie 7 dni

        const result = [];
        for (
            let date = startDate;
            date <= today;
            date.setDate(date.getDate() + 1)
        ) {
            const formattedDate = date.toISOString().split("T")[0]; // Format YYYY-MM-DD
            const existingData = data.find(
                (item) => item.day === formattedDate
            );
            result.push(
                existingData || {
                    day: formattedDate,
                    daily_orders: 0,
                    daily_revenue: 0,
                }
            );
        }
        return result;
    };

    useEffect(() => {
        const fetchStatistics = async () => {
            setLoading(true);
            try {
                const response1 = await axios.get(
                    `/api/statistics/orders?user_id=${auth.user.id}&seller_id=${sellerId}`
                );
                const response2 = await axios.get(
                    `/api/statistics/revenue?user_id=${auth.user.id}&seller_id=${sellerId}`
                );
                setStatistics({
                    ...response1.data,
                    daily: fillMissingDays(response1.data.daily), // Wypełnij brakujące dni
                });

                setRevenue({
                    ...response2.data,
                    daily: fillMissingDays(response2.data.daily), // Wypełnij brakujące dni
                });
            } catch (error) {
                console.error("Error fetching statiscics:", error);
                setError(
                    "Wystąpił błąd podczas ładowania statystyk. Spróbuj ponownie później."
                );
            } finally {
                setLoading(false);
            }
        };

        if (sellerId) {
            fetchStatistics();
        }
    }, [sellerId]);

    const handleTypeChange = (type) => {
        setSelectedType(type);
        setSelectedPeriod("daily");
    };

    const handlePeriodChange = (event) => {
        setSelectedPeriod(event.target.value);
    };

    const dataToDisplay =
        selectedType === "orders"
            ? statistics[selectedPeriod]
            : revenue[selectedPeriod];

    const periodTranslations = {
        daily: "Dzienne",
        weekly: "Tygodniowe",
        monthly: "Miesięczne",
        yearly: "Roczne",
    };

    const label =
        selectedType === "orders"
            ? `${periodTranslations[selectedPeriod]} zamówienia`
            : `${periodTranslations[selectedPeriod]} przychód`;

    if (loading) {
        return (
            <>
                <MyShopNavbar user={auth.user} sellerId={sellerId} />
                <div className="myshop-container">
                    <MyShopNavigation sellerId={sellerId} />
                    <div className="myshop-right-container">
                        <Loading />
                    </div>
                </div>

                <Footer />
            </>
        );
    }

    if (error) {
        return <p>{error}</p>;
    }

    return (
        <>
            <MyShopNavbar user={auth.user} sellerId={sellerId} />
            <div className="myshop-container">
                <MyShopNavigation sellerId={sellerId} />
                <div className="myshop-right-container">
                    <div>
                        {/* Menu wyboru typu */}
                        <div className="menu-container">
                            <button
                                className={`menu-button ${
                                    selectedType === "orders" ? "active" : ""
                                }`}
                                onClick={() => handleTypeChange("orders")}
                            >
                                Zamówienia
                            </button>
                            <button
                                className={`menu-button ${
                                    selectedType === "revenue" ? "active" : ""
                                }`}
                                onClick={() => handleTypeChange("revenue")}
                            >
                                Przychody
                            </button>
                        </div>

                        {/* Checkboxy dla okresu */}
                        <div className="checkbox-container">
                            <label>
                                <input
                                    type="radio"
                                    value="daily"
                                    checked={selectedPeriod === "daily"}
                                    onChange={handlePeriodChange}
                                />
                                Dzienny
                            </label>
                            <label>
                                <input
                                    type="radio"
                                    value="weekly"
                                    checked={selectedPeriod === "weekly"}
                                    onChange={handlePeriodChange}
                                />
                                Tygodniowy
                            </label>
                            <label>
                                <input
                                    type="radio"
                                    value="monthly"
                                    checked={selectedPeriod === "monthly"}
                                    onChange={handlePeriodChange}
                                />
                                Miesięczny
                            </label>
                            <label>
                                <input
                                    type="radio"
                                    value="yearly"
                                    checked={selectedPeriod === "yearly"}
                                    onChange={handlePeriodChange}
                                />
                                Roczny
                            </label>
                        </div>
                    </div>

                    {/* Wykres */}
                    <Chart
                        data={dataToDisplay}
                        label={label}
                        isOrderChart={selectedType === "orders"}
                    />
                </div>
            </div>
            <Footer />
        </>
    );
}
