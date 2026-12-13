import React, { useState, useEffect } from "react";
import axios from "axios";
import Footer from "@/Components/Footer";
import MyShopNavbar from "./Profile/Partials/MyShopPartials/MyShopNavbar";
import Loading from "@/Components/Loading";
import MyShopNavigation from "./Profile/Partials/MyShopPartials/MyShopNavigation";
import Toast from "@/Components/Toast";
import "../../css/MyShop.css";

export default function MyShopPrizes({ auth }) {
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState(null);
    const [sellerId, setSellerId] = useState(null);
    const [toastType, setToastType] = useState(null);
    const [toastMessage, setToastMessage] = useState("");
    const [prizes, setPrizes] = useState([]);
    const [conditions, setConditions] = useState([]);
    const [newPrize, setNewPrize] = useState({
        name: "",
        discount: 0,
        min_points: 0,
        type_discount: "",
        start_date: "",
        end_date: "",
    });

    const [newCondition, setNewCondition] = useState({
        amount_divisor: 0,
        points: 0,
        start_date: "",
        end_date: "",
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
        const fetchSellerData = async () => {
            setLoading(true);
            try {
                const response = await axios.get(
                    `/api/sellers/show?user_id=${auth.user.id}`
                );
                if (response.data.success && response.data.seller) {
                    setSellerId(response.data.seller.seller_id);
                    await fetchPrizes(response.data.seller.seller_id);
                    await fetchConditions(response.data.seller.seller_id);
                } else {
                    setError("Nie znaleziono sprzedawcy.");
                }
            } catch (err) {
                console.error("Failed to fetch seller information:", err);
                setError("Błąd podczas pobierania informacji o sprzedawcy.");
            } finally {
                setLoading(false);
            }
        };

        fetchSellerData();
    }, [auth.user.id]);

    const fetchPrizes = async (sellerId) => {
        try {
            const response = await axios.get(
                `/api/prizes/list_seller/${sellerId}`
            );
            setPrizes(response.data.prizes || []);
        } catch (err) {
            console.error("Failed to fetch prizes:", err);
            setPrizes([]);
        }
    };

    const fetchConditions = async (sellerId) => {
        try {
            const response = await axios.get(
                `/api/conditions_for_awarding_points/show_seller/${sellerId}`
            );
            setConditions(response.data.conditions || []);
        } catch (err) {
            console.error("Failed to fetch conditions:", err);
            setConditions([]);
        }
    };

    const handleAddPrize = async () => {
        if (
            newPrize.end_date &&
            newPrize.start_date &&
            new Date(newPrize.end_date) < new Date(newPrize.start_date)
        ) {
            triggerToast(
                "warning",
                "Data zakończenia nie może być wcześniejsza niż data rozpoczęcia."
            );
            return;
        }

        try {
            const response = await axios.post(`/api/prizes/add`, {
                seller_id: sellerId,
                name: newPrize.name,
                discount: newPrize.discount,
                min_points: newPrize.min_points,
                type_discount: newPrize.type_discount,
                start_date: newPrize.start_date,
                end_date: newPrize.end_date,
            });

            if (response.data.success) {
                setPrizes((prev) => [...prev, response.data.prize]);
                setNewPrize({
                    name: "",
                    discount: 0,
                    min_points: 0,
                    type_discount: "",
                    start_date: "",
                    end_date: "",
                });
                triggerToast("success", response.data.message);
            }
        } catch (err) {
            console.error("Failed to add prize:", err);
            triggerToast("error", "Błąd podczas dodawania nagrody.");
        }
    };

    const handleAddCondition = async () => {
        if (
            newCondition.end_date &&
            newCondition.start_date &&
            new Date(newCondition.end_date) < new Date(newCondition.start_date)
        ) {
            triggerToast(
                "warning",
                "Data zakończenia nie może być wcześniejsza niż data rozpoczęcia."
            );
            return;
        }

        try {
            const response = await axios.post(
                `/api/conditions_for_awarding_points/add`,
                {
                    seller_id: sellerId,
                    amount_divisor: newCondition.amount_divisor,
                    points: newCondition.points,
                    start_date: newCondition.start_date,
                    end_date: newCondition.end_date,
                }
            );

            if (response.data.success) {
                setConditions((prev) => [...prev, response.data.condition]);
                setNewCondition({
                    amount_divisor: 0,
                    points: 0,
                    start_date: "",
                    end_date: "",
                });
                triggerToast("success", response.data.message);
            }
        } catch (err) {
            console.error("Failed to add condition:", err);
            triggerToast("error", "Błąd podczas dodawania warunku.");
        }
    };

    const handleDeletePrize = async (id) => {
        try {
            const response = await axios.delete(`/api/prizes/delete/${id}`);
            if (response.data.success) {
                setPrizes((prev) => prev.filter((prize) => prize.id !== id));
                triggerToast("success", "Usunięto nagrodę.");
            }
        } catch (err) {
            console.error("Failed to delete prize:", err);
            triggerToast("error", "Błąd podczas usuwania nagrody.");
        }
    };

    const handleDeleteCondition = async (id) => {
        try {
            const response = await axios.delete(
                `/api/conditions_for_awarding_points/delete/${id}`
            );
            if (response.data.success) {
                setConditions((prev) =>
                    prev.filter((condition) => condition.id !== id)
                );
                triggerToast("success", "Usunięto warunek.");
            }
        } catch (err) {
            console.error("Failed to delete condition:", err);
            triggerToast("error", "Błąd podczas usuwania warunku.");
        }
    };

    if (loading) {
        return (
            <>
                <MyShopNavbar user={auth.user} sellerId={sellerId} />
                <div className="myshop-container">
                    <MyShopNavigation sellerId={sellerId} />
                    <div className="myshop-right-container">
                        <div className="myshop-prize">
                            <Loading />
                        </div>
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
                    <div className="myshop-prize">
                        <h1>Zarządzanie punktami i nagrodami</h1>

                        <div className="prizes-section">
                            <h3>Twoje nagrody</h3>
                            <ul>
                                {Array.isArray(prizes) &&
                                    prizes.map((prize) => (
                                        <li key={prize.id}>
                                            {prize.name} - Zniżka:{" "}
                                            {prize.discount}% - Min. punkty:{" "}
                                            {prize.min_points}
                                            <button
                                                onClick={() =>
                                                    handleDeletePrize(prize.id)
                                                }
                                            >
                                                Usuń
                                            </button>
                                        </li>
                                    ))}
                            </ul>
                            <div>
                                <h4>Dodaj nagrodę</h4>
                                <p>Nazwa</p>
                                <input
                                    type="text"
                                    placeholder="Nazwa"
                                    value={newPrize.name}
                                    onChange={(e) =>
                                        setNewPrize({
                                            ...newPrize,
                                            name: e.target.value,
                                        })
                                    }
                                />
                                <p>Zniżka %</p>
                                <input
                                    type="number"
                                    placeholder="Zniżka %"
                                    value={newPrize.discount}
                                    onChange={(e) =>
                                        setNewPrize({
                                            ...newPrize,
                                            discount: parseInt(
                                                e.target.value,
                                                10
                                            ),
                                        })
                                    }
                                />
                                <p>Min. punkty</p>
                                <input
                                    type="number"
                                    placeholder="Min. punkty"
                                    value={newPrize.min_points}
                                    onChange={(e) =>
                                        setNewPrize({
                                            ...newPrize,
                                            min_points: parseInt(
                                                e.target.value,
                                                10
                                            ),
                                        })
                                    }
                                />
                                <p>Typ zniżki</p>
                                <input
                                    type="text"
                                    placeholder="Typ zniżki"
                                    value={newPrize.type_discount}
                                    onChange={(e) =>
                                        setNewPrize({
                                            ...newPrize,
                                            type_discount: e.target.value,
                                        })
                                    }
                                />
                                <p>Data rozpoczęcia</p>
                                <input
                                    type="date"
                                    value={newPrize.start_date}
                                    onChange={(e) =>
                                        setNewPrize({
                                            ...newPrize,
                                            start_date: e.target.value,
                                        })
                                    }
                                />
                                <p>Data zakończenia</p>
                                <input
                                    type="date"
                                    value={newPrize.end_date}
                                    onChange={(e) =>
                                        setNewPrize({
                                            ...newPrize,
                                            end_date: e.target.value,
                                        })
                                    }
                                />
                                <button onClick={handleAddPrize}>Dodaj</button>
                            </div>
                        </div>

                        <div className="conditions-section">
                            <h3>Warunki przyznawania punktów</h3>
                            <ul>
                                {Array.isArray(conditions) &&
                                    conditions.map((condition) => (
                                        <li key={condition.id}>
                                            Kwota: {condition.amount_divisor} zł
                                            - Punkty: {condition.points}
                                            <button
                                                onClick={() =>
                                                    handleDeleteCondition(
                                                        condition.id
                                                    )
                                                }
                                            >
                                                Usuń
                                            </button>
                                        </li>
                                    ))}
                            </ul>
                            <div>
                                <h4>Dodaj warunek</h4>
                                <p>Kwota (zł)</p>
                                <input
                                    type="number"
                                    placeholder="Kwota (zł)"
                                    value={newCondition.amount_divisor}
                                    onChange={(e) =>
                                        setNewCondition({
                                            ...newCondition,
                                            amount_divisor: parseInt(
                                                e.target.value,
                                                10
                                            ),
                                        })
                                    }
                                />
                                <p>Punkty</p>
                                <input
                                    type="number"
                                    placeholder="Punkty"
                                    value={newCondition.points}
                                    onChange={(e) =>
                                        setNewCondition({
                                            ...newCondition,
                                            points: parseInt(
                                                e.target.value,
                                                10
                                            ),
                                        })
                                    }
                                />
                                <p>Data rozpoczęcia</p>
                                <input
                                    type="date"
                                    value={newCondition.start_date}
                                    onChange={(e) =>
                                        setNewCondition({
                                            ...newCondition,
                                            start_date: e.target.value,
                                        })
                                    }
                                />
                                <p>Data zakończenia</p>
                                <input
                                    type="date"
                                    value={newCondition.end_date}
                                    onChange={(e) =>
                                        setNewCondition({
                                            ...newCondition,
                                            end_date: e.target.value,
                                        })
                                    }
                                />

                                <button onClick={handleAddCondition}>
                                    Dodaj
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <Footer />
            <Toast type={toastType} message={toastMessage} />
        </>
    );
}
