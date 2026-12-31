import apiFetch from "@wordpress/api-fetch";
import { addQueryArgs } from "@wordpress/url";
import { useState, useEffect } from "@wordpress/element";
import "./admin_page.css";

const App = () => {
    const [subscribers, setSubscribers] = useState([]);
    const [isLoading, setIsLoading] = useState(true);
    const [error, setError] = useState(null);
    const [page, setPage] = useState(1);
    const [perPage, setPerPage] = useState(20);
    // Page stays the same on a retry, so this number is what makes the effect run again.
    const [retryCount, setRetryCount] = useState(0);

    useEffect(() => {
        setIsLoading(true);
        setError(null);

        const path = addQueryArgs('bisn/v1/subscribe', {
            per_page: perPage,
            page: page,
        });

        apiFetch({ path })
            .then((response) => {
                setSubscribers(response);
            })
            .catch((err) => {
                setError(err.message);
            })
            .finally(() => {
                setIsLoading(false);
            });
    }, [page, perPage, retryCount]);

    const handlePerPage = (selectedNumber) => {
        setPerPage(selectedNumber);
        setPage(1);
    }

    if (isLoading) return <Loading />
    if (error) return <Error onRetry={() => setRetryCount(retryCount + 1)} />
    if (subscribers.total_products == 0) return <EmptyState />

    return (
        <>
            <table className="widefat striped">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Waiting</th>
                        <th>Failed</th>
                    </tr>
                </thead>

                <tbody>
                    {
                        subscribers.data.map((list) => (
                            <tr key={list.id}>
                                <td>{list.product_name}</td>
                                <td>{list.waiting}</td>
                                <td>{list.failed}</td>
                            </tr>
                        ))
                    }
                </tbody>
            </table>

            {/* Dropdown No of Products to shown on page. */}
            <div className="bisn-pagination">
                <div className="bisn-per-page">
                    <label htmlFor="bisn-per-page">Per page:</label>
                    <select id="bisn-per-page" className="bisn-per-page-select" value={perPage}
                        onChange={(e) => handlePerPage(e.target.value)}>
                        <option value="5">5</option>
                        <option value="10">10</option>
                        <option value="20">20</option>
                        <option value="30">30</option>
                        <option value="40">40</option>
                    </select>
                </div>
                {
                    subscribers.total_pages > 1 &&
                    (
                        <Pagination
                            currentPage={page}
                            changePageNumber={setPage}
                            isLoading={isLoading}
                            totalPage={subscribers.total_pages}
                        />
                    )
                }
            </div>
        </>


    )
}

function Loading() {
    return (
        <div style={{
            padding: '40px',
            textAlign: 'center',
            color: '#646970'
        }}>
            <span>Loading waitlist...</span>
        </div>
    )
}

function Error({ onRetry }) {
    return (
        <div style={{
            padding: '16px 20px',
            background: '#fcf0f1',
            border: '1px solid #d63638',
            borderLeft: '4px solid #d63638',
            borderRadius: '4px',
            color: '#8a2424'
        }}>
            <strong>Something went wrong!</strong>
            <p style={{ margin: '6px 0 0' }}>
                Unable to load waitlist. Please try again.
            </p>
            <button type="button" className="button" style={{ marginTop: '12px' }} onClick={onRetry}>
                Try again
            </button>
        </div>
    )
}

function EmptyState() {
    return (
        <div style={{
            padding: '40px 20px',
            textAlign: 'center',
            background: '#fff',
            border: '1px solid #dcdcde',
            borderRadius: '4px'
        }}>
            <h3 style={{ margin: '0 0 8px', color: '#1d2327' }}>
                No customers waiting
            </h3>
            <p style={{ margin: 0, color: '#646970' }}>
                There are currently no products with waiting subscribers.
            </p>
        </div>
    )
}

function Pagination({ currentPage, changePageNumber, isLoading, totalPage }) {

    const handleChangePage = (direction) => {
        // Edge Case: User delete disabled attribute and try to click!
        if (direction == 'forward') {
            if (currentPage >= totalPage) {
                return;
            }

            changePageNumber(currentPage + 1);
            return;
        }

        if (direction == 'backward') {
            if (currentPage <= 1) {
                return;
            }

            changePageNumber(currentPage - 1);
            return;
        }

        return;
    }

    return (
        <>
            <button className="bisn-page-btn"
                disabled={currentPage <= 1 || isLoading}
                onClick={() => handleChangePage('backward')}>
                Previous
            </button>

            <span className="bisn-page-info">
                Page {currentPage} of {totalPage}
            </span>

            <button className="bisn-page-btn"
                disabled={currentPage >= totalPage || isLoading}
                onClick={() => handleChangePage('forward')}>
                Next
            </button>
        </>
    )
}

export default App;